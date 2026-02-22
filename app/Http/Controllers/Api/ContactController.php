<?php

namespace App\Http\Controllers\Api;

use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ContactController extends BaseApiController
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'    => ['required', 'string', 'min:2', 'max:100'],
            'phone'   => ['required', 'string', 'regex:/^0[789][01]\d{8}$/'],
            'email'   => ['nullable', 'email'],
            'subject' => ['required', 'string', 'min:3', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        ContactMessage::create($validated);

        // In production: Mail::to('info@kgshia.ng')->queue(new ContactFormMail($validated));

        return $this->created(null, 'Your message has been received. We will respond within 1–2 business days.');
    }
}
