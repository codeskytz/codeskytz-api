<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Mail\ContactNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    /**
     * Get all contacts (admin)
     */
    public function index()
    {
        $contacts = Contact::latest()->paginate(15);
        return response()->json($contacts);
    }

    /**
     * Get unread contacts
     */
    public function unread()
    {
        $contacts = Contact::unread()->latest()->paginate(15);
        return response()->json($contacts);
    }

    /**
     * Store a new contact submission
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|min:10',
        ]);

        $validated['status'] = 'unread';

        $contact = Contact::create($validated);

        try {
            // Send notification email
            Mail::to(config('contact.admin_email'))
                ->send(new ContactNotification($contact));
        } catch (\Exception $e) {
            // Log error but don't fail the contact submission
            \Log::error('Failed to send contact notification email', [
                'contact_id' => $contact->id,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'message' => 'Your message has been sent successfully. We will get back to you soon!',
            'contact' => $contact,
        ], 201);
    }

    /**
     * Get single contact
     */
    public function show(Contact $contact)
    {
        // Mark as read
        if ($contact->status === 'unread') {
            $contact->update(['status' => 'read']);
        }

        return response()->json($contact);
    }

    /**
     * Mark contact as replied
     */
    public function markReplied(Contact $contact)
    {
        $contact->update([
            'status' => 'replied',
            'replied_at' => now(),
        ]);

        return response()->json([
            'message' => 'Contact marked as replied',
            'contact' => $contact,
        ]);
    }

    /**
     * Delete contact
     */
    public function destroy(Contact $contact)
    {
        $contact->delete();

        return response()->json([
            'message' => 'Contact deleted successfully',
        ]);
    }
}
