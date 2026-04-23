@extends('layout.app')

@section('content')
@push('blog-meta')
<title>Delete Account - Neighbrsnook Pvt. Ltd.</title>

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<!-- Description -->
<meta name="description" content="Delete your Neighbrsnook account easily using this form. Enter your name, email, phone number and submit a deletion request.">

<!-- Robots -->
<meta name="robots" content="index, follow">

<!-- Canonical -->
<link rel="canonical" href="https://neighbrsnook.com/delete-account" />

<!-- Open Graph -->
<meta property="og:title" content="Delete Account - Neighbrsnook Pvt. Ltd.">
<meta property="og:description" content="Delete your Neighbrsnook account easily using this form. Enter your details and submit a deletion request.">
<meta property="og:url" content="https://neighbrsnook.com/delete-account">
<meta property="og:site_name" content="Neighbrsnook">
<meta property="og:type" content="article">
<meta property="article:published_time" content="2024-10-16T11:06:42+00:00">
<meta property="article:modified_time" content="2024-12-17T07:06:17+00:00">

<!-- Twitter -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Delete Account - Neighbrsnook Pvt. Ltd.">
<meta name="twitter:description" content="Delete your Neighbrsnook account easily using this form.">

<!-- JSON-LD Schema -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "BreadcrumbList",
      "itemListElement": [
        {
          "@type": "ListItem",
          "position": 1,
          "name": "Home",
          "item": "https://neighbrsnook.com"
        },
        {
          "@type": "ListItem",
          "position": 2,
          "name": "Delete Account",
          "item": "https://neighbrsnook.com/delete-account"
        }
      ]
    },
    {
      "@type": "WebPage",
      "name": "Delete Account - Neighbrsnook Pvt. Ltd.",
      "description": "Delete your Neighbrsnook account easily using this form.",
      "url": "https://neighbrsnook.com/delete-account",
      "datePublished": "2024-10-16T11:06:42+00:00",
      "dateModified": "2024-12-17T07:06:17+00:00",
      "isPartOf": {
        "@type": "WebSite",
        "url": "https://neighbrsnook.com",
        "name": "Neighbrsnook Pvt. Ltd."
      }
    }
  ]
}
</script>
@endpush






<style>
    .policy-box p,
    .policy-box li {
        font-size: 16px;
        line-height: 1.7;
        color: #4b4b4b;
    }

    .policy-box h4 {
        color: #222;
    }

    .policy-box h6 {
        color: #333;
    }
</style>

<section class="py-5" style="background:#f8f9fa;">
    <div class="container">
        <div class="text-center mb-5" style="background: var(--bg-gradient); padding: 25px; border-radius: 8px;">
            <h2 class="fw-bold text-white mb-2">Delete Account</h2>

        </div>



        <div class="bg-white p-4 p-md-5 shadow rounded-3 policy-box">

            <div class="row justify-content-center">
                <div class="col-md-8">


                    <!-- Form Card -->
                    <div class="p-4 p-md-5 shadow-sm rounded"
                        style="background: var(--color-primary); color: var(--white);">

                        <form action="{{ route('delete.request') }}" method="POST">
                            @csrf

                            <!-- Name -->
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Your Name *</label>
                                <input type="text" name="name" class="form-control"
                                    placeholder="Full Name" required>
                            </div>

                            <!-- Email -->
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Your Email *</label>
                                <input type="email" name="email" class="form-control"
                                    placeholder="Email ID" required>
                            </div>

                            <!-- Phone -->
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Your Phone Number *</label>
                                <input type="text" name="phone" class="form-control"
                                    placeholder="Phone" required>
                            </div>

                            <!-- Subject -->
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Subject</label>
                                <input type="text" name="subject" class="form-control"
                                    placeholder="Subject">
                            </div>

                            <!-- Message -->
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Comment or Message</label>
                                <textarea name="message" class="form-control" rows="4"
                                    placeholder="Message"></textarea>
                            </div>

                            <!-- Submit Button -->
                            <div class="text-center">
                                <button type="submit"
                                    class="btn px-4 py-2 fw-bold"
                                    style="background: var(--white); color: var(--color-primary); border-radius: 8px;">
                                    Submit
                                </button>
                            </div>

                        </form>
                    </div>

                </div>
            </div>




        </div>
    </div>
</section>

@endsection