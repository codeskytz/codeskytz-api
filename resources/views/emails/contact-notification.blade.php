<x-mail::message>
# New Contact Form Submission

A new message has been submitted through your contact form.

**From:** {{ $contact->name }}  
**Email:** {{ $contact->email }}  
**Phone:** {{ $contact->phone ?? 'Not provided' }}  
**Subject:** {{ $contact->subject }}

## Message

{{ $contact->message }}

---

**Submitted at:** {{ $contact->created_at->format('F d, Y \a\t h:i A') }}

<x-mail::button :url="config('app.url') . '/admin/contacts/' . $contact->id">
View in Admin Panel
</x-mail::button>

Thanks,  
{{ config('app.name') }}
