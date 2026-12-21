<?php

namespace App\Http\Controllers;

use App\Models\WebsiteEnquiry;
use App\Support\EnquiryNotifications;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WebsiteContactController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'type' => ['nullable', 'string', 'max:80'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $enquiry = WebsiteEnquiry::query()->create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            'enquiry_type' => filled($data['type'] ?? null) ? trim($data['type']) : null,
            'message' => trim($data['message']),
            'is_read' => false,
        ]);

        EnquiryNotifications::received($enquiry);

        return back()->with('enquiry_sent', 'Thank you. Our office received your enquiry.');
    }
}
