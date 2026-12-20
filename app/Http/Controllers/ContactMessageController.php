<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\SiteSetting;
use App\Notifications\ContactMessageReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/** The contact form block: keep the message and send it to the shop's email. */
class ContactMessageController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        // Bots fill the hidden field; pretend all went well.
        if (filled($request->input('website'))) {
            return back()->with('contact_sent', true);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'topic' => ['nullable', 'string', 'max:120'],
            'message' => ['required', 'string', 'min:5', 'max:5000'],
            'page' => ['nullable', 'string', 'max:120'],
            'locale' => ['nullable', 'string', 'max:5'],
        ]);

        $message = ContactMessage::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'topic' => $data['topic'] ?? null,
            'message' => $data['message'],
            'page_code' => $data['page'] ?? null,
            'locale' => \App\Support\Locales::valid($data['locale'] ?? app()->getLocale()),
            'ip' => $request->ip(),
        ]);

        $to = SiteSetting::contacts()['email'];
        if ($to !== '') {
            try {
                Notification::route('mail', $to)->notify(new ContactMessageReceived($message));
            } catch (\Throwable $e) {
                // The message is saved either way; a mail problem must not lose it for the visitor.
                Log::warning('Contact form mail failed', ['id' => $message->id, 'error' => $e->getMessage()]);
            }
        }

        return back()->with('contact_sent', true)->withFragment('contact-form');
    }
}
