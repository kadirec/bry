<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CorporateLead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CorporateLeadController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.contact-messages.index', ['source' => 'corporate']);
    }

    public function show(CorporateLead $corporateLead): View
    {
        return view('admin.corporate_leads.show', [
            'lead' => $corporateLead,
        ]);
    }

    public function update(Request $request, CorporateLead $corporateLead): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(CorporateLead::STATUSES))],
            'notes'  => ['nullable', 'string', 'max:6000'],
        ]);

        $corporateLead->update($data);

        return redirect()->route('admin.corporate-leads.show', $corporateLead)
            ->with('status', 'Kayıt güncellendi.');
    }

    public function destroy(CorporateLead $corporateLead): RedirectResponse
    {
        $corporateLead->delete();
        return redirect()->route('admin.contact-messages.index', ['source' => 'corporate'])
            ->with('status', 'Kayıt silindi.');
    }
}
