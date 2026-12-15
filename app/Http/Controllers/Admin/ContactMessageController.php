<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ContactMessageController as PublicContactController;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\CorporateLead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    private const PER_PAGE = 30;

    private const SOURCE_LABELS = [
        'all'       => 'Tümü',
        'contact'   => 'İletişim Formları',
        'corporate' => 'Kurumsal Teklifler',
        'pdf'       => 'PDF Talepleri',
    ];

    public function index(Request $request): View
    {
        $source = $request->string('source')->toString();
        if (!array_key_exists($source, self::SOURCE_LABELS)) {
            $source = 'all';
        }

        $status = $request->string('status')->toString();
        $validStatuses = ContactMessage::STATUSES; // Same keys as CorporateLead::STATUSES

        $sourceCounts = $this->sourceCounts();

        if ($source === 'all') {
            return $this->indexAll($request, $validStatuses, $sourceCounts);
        }

        switch ($source) {
            case 'contact':
                $query = ContactMessage::nonPdfRequests();
                $countQuery = ContactMessage::nonPdfRequests();
                break;
            case 'pdf':
                $query = ContactMessage::pdfRequests();
                $countQuery = ContactMessage::pdfRequests();
                break;
            case 'corporate':
                $query = CorporateLead::query();
                $countQuery = CorporateLead::query();
                break;
        }

        if ($status && array_key_exists($status, $validStatuses)) {
            $query->where('status', $status);
        }

        $items = $query->orderByDesc('created_at')->paginate(self::PER_PAGE)->withQueryString();
        $statusCounts = $countQuery->selectRaw('status, count(*) as c')
            ->groupBy('status')->pluck('c', 'status')->all();

        return view('admin.contact_messages.index', [
            'items'        => $items,
            'source'       => $source,
            'sourceLabels' => self::SOURCE_LABELS,
            'sourceCounts' => $sourceCounts,
            'statuses'     => $validStatuses,
            'activeStatus' => $status,
            'statusCounts' => $statusCounts,
            'pdfStats'     => $source === 'pdf' ? $this->pdfStats() : null,
        ]);
    }

    private function indexAll(Request $request, array $validStatuses, array $sourceCounts): View
    {
        $status = $request->string('status')->toString();
        $page = $request->integer('page', 1);

        $cQ = DB::table('contact_messages')
            ->select('id', 'created_at', DB::raw("'contact_message' as _type"));
        $lQ = DB::table('corporate_leads')
            ->select('id', 'created_at', DB::raw("'corporate_lead' as _type"));

        if ($status && array_key_exists($status, $validStatuses)) {
            $cQ->where('status', $status);
            $lQ->where('status', $status);
        }

        $total = (clone $cQ)->count() + (clone $lQ)->count();

        $rows = DB::query()
            ->fromSub($cQ->unionAll($lQ), 'unified')
            ->orderByDesc('created_at')
            ->offset(($page - 1) * self::PER_PAGE)
            ->limit(self::PER_PAGE)
            ->get();

        // Hydrate models
        $contactIds = $rows->where('_type', 'contact_message')->pluck('id')->all();
        $corpIds = $rows->where('_type', 'corporate_lead')->pluck('id')->all();

        $contacts = $contactIds ? ContactMessage::whereIn('id', $contactIds)->get()->keyBy('id') : collect();
        $corps = $corpIds ? CorporateLead::whereIn('id', $corpIds)->get()->keyBy('id') : collect();

        $ordered = $rows->map(function ($row) use ($contacts, $corps) {
            if ($row->_type === 'contact_message') {
                $model = $contacts->get($row->id);
                if ($model) {
                    $model->_source = $model->isPdfRequest() ? 'pdf' : 'contact';
                }
                return $model;
            }
            $model = $corps->get($row->id);
            if ($model) {
                $model->_source = 'corporate';
            }
            return $model;
        })->filter();

        $items = new LengthAwarePaginator($ordered, $total, self::PER_PAGE, $page, [
            'path'  => $request->url(),
            'query' => $request->query(),
        ]);

        // Combined status counts
        $cCounts = ContactMessage::selectRaw('status, count(*) as c')
            ->groupBy('status')->pluck('c', 'status')->all();
        $lCounts = CorporateLead::selectRaw('status, count(*) as c')
            ->groupBy('status')->pluck('c', 'status')->all();
        $statusCounts = [];
        foreach ($validStatuses as $key => $label) {
            $statusCounts[$key] = ($cCounts[$key] ?? 0) + ($lCounts[$key] ?? 0);
        }

        return view('admin.contact_messages.index', [
            'items'        => $items,
            'source'       => 'all',
            'sourceLabels' => self::SOURCE_LABELS,
            'sourceCounts' => $sourceCounts,
            'statuses'     => $validStatuses,
            'activeStatus' => $status,
            'statusCounts' => $statusCounts,
            'pdfStats'     => $this->pdfStats(),
        ]);
    }

    private function sourceCounts(): array
    {
        $pdfCount = ContactMessage::pdfRequests()->count();
        $contactCount = ContactMessage::nonPdfRequests()->count();
        $corporateCount = CorporateLead::count();

        return [
            'all'       => $contactCount + $pdfCount + $corporateCount,
            'contact'   => $contactCount,
            'corporate' => $corporateCount,
            'pdf'       => $pdfCount,
        ];
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->input('ids', []);

        if (empty($ids)) {
            return redirect()->back()->with('status', 'Silinecek kayıt seçilmedi.');
        }

        $contactIds = [];
        $corporateIds = [];

        foreach ($ids as $entry) {
            [$type, $id] = explode(':', $entry, 2);
            if ($type === 'contact') {
                $contactIds[] = (int) $id;
            } elseif ($type === 'corporate') {
                $corporateIds[] = (int) $id;
            }
        }

        $deleted = 0;

        if ($contactIds) {
            $deleted += ContactMessage::whereIn('id', $contactIds)->delete();
        }
        if ($corporateIds) {
            $deleted += CorporateLead::whereIn('id', $corporateIds)->delete();
        }

        return redirect()->back()->with('status', "{$deleted} kayıt silindi.");
    }

    public function show(ContactMessage $contactMessage): View
    {
        return view('admin.contact_messages.show', [
            'message' => $contactMessage,
        ]);
    }

    public function update(Request $request, ContactMessage $contactMessage): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(ContactMessage::STATUSES))],
            'notes'  => ['nullable', 'string', 'max:6000'],
        ]);

        $contactMessage->update($data);

        return redirect()->route('admin.contact-messages.show', $contactMessage)
            ->with('status', 'Mesaj güncellendi.');
    }

    public function resend(ContactMessage $contactMessage, PublicContactController $public): RedirectResponse
    {
        $ok = $public->sendAcknowledgement($contactMessage);

        return redirect()->route('admin.contact-messages.show', $contactMessage)
            ->with('status', $ok
                ? 'Mail yeniden gönderildi.'
                : 'Mail gönderilemedi. Detaylar için "Mail Durumu" kartındaki hata mesajına bakın.');
    }

    public function destroy(ContactMessage $contactMessage): RedirectResponse
    {
        $contactMessage->delete();
        return redirect()->route('admin.contact-messages.index')
            ->with('status', 'Mesaj silindi.');
    }

    protected function pdfStats(): array
    {
        $base = ContactMessage::pdfRequests();

        return [
            'total'      => (clone $base)->count(),
            'sent'       => (clone $base)->where('mail_status', 'sent')->count(),
            'failed'     => (clone $base)->where('mail_status', 'failed')->count(),
            'pending'    => (clone $base)->whereIn('mail_status', ['pending', 'skipped'])->count(),
            'downloaded' => (clone $base)->where('pdf_download_count', '>', 0)->count(),
            'downloads'  => (int) (clone $base)->sum('pdf_download_count'),
        ];
    }
}
