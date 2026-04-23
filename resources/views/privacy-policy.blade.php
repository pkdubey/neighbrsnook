@extends('layout.app')

@section('content')
@push('blog-meta')
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />

<title>Privacy Policy - Neighbrsnook Pvt. Ltd.</title>

<!-- Canonical -->
<link rel="canonical" href="https://neighbrsnook.com/privacy-policy/" />

<!-- Meta Description -->
<meta name="description" content="Read the official Privacy Policy of Neighbrsnook Pvt. Ltd. to understand how we collect, use, protect, and handle your personal information." />

<!-- Robots -->
<meta name="robots" content="index, follow, max-image-preview:large" />

<!-- Keywords (Optional but OK) -->
<meta name="keywords" content="Neighbrsnook privacy policy, data protection, user privacy, neighbour community app privacy" />

<!-- Open Graph -->
<meta property="og:locale" content="en_US" />
<meta property="og:type" content="article" />
<meta property="og:title" content="Privacy Policy - Neighbrsnook Pvt. Ltd." />
<meta property="og:description" content="Official Privacy Policy of Neighbrsnook Pvt. Ltd., explaining how we manage and protect user information." />
<meta property="og:url" content="https://neighbrsnook.com/privacy-policy/" />
<meta property="og:site_name" content="Neighbrsnook Pvt. Ltd." />
<meta property="og:image" content="https://neighbrsnook.com/assets_blog/img/logo-dark.png" />

<!-- Twitter Card -->
<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:title" content="Privacy Policy - Neighbrsnook Pvt. Ltd." />
<meta name="twitter:description" content="Read Neighbrsnook's Privacy Policy to understand how we use and protect your data." />
<meta name="twitter:image" content="https://neighbrsnook.com/assets_blog/img/logo-dark.png" />

<!-- Google Tag (Analytics) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-Y0RKNNTGPJ"></script>
<script>
    window.dataLayer = window.dataLayer || [];

    function gtag() {
        dataLayer.push(arguments);
    }
    gtag('js', new Date());
    gtag('config', 'G-Y0RKNNTGPJ');
    gtag('config', 'AW-16829505749');
</script>

<!-- Facebook Pixel -->
<script>
    ! function(f, b, e, v, n, t, s) {
        if (f.fbq) return;
        n = f.fbq = function() {
            n.callMethod ?
                n.callMethod.apply(n, arguments) : n.queue.push(arguments)
        };
        if (!f._fbq) f._fbq = n;
        n.push = n;
        n.loaded = !0;
        n.version = '2.0';
        n.queue = [];
        t = b.createElement(e);
        t.async = !0;
        t.src = v;
        s = b.getElementsByTagName(e)[0];
        s.parentNode.insertBefore(t, s)
    }(window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '616808327740986');
    fbq('track', 'PageView');
</script>

<!-- Schema Markup (Privacy Policy Page) -->
<script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "WebPage",
        "name": "Privacy Policy - Neighbrsnook Pvt. Ltd.",
        "url": "https://neighbrsnook.com/privacy-policy/",
        "description": "Official Privacy Policy of Neighbrsnook Pvt. Ltd.",
        "publisher": {
            "@type": "Organization",
            "name": "Neighbrsnook Pvt. Ltd.",
            "url": "https://neighbrsnook.com",
            "logo": {
                "@type": "ImageObject",
                "url": "https://neighbrsnook.com/assets_blog/img/logo-dark.png"
            }
        }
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
            <h2 class="fw-bold text-white mb-2">Privacy Policy</h2>
            <p class="text-white">Last Updated: 24/09/2023</p>
        </div>


        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-lg-10">

                    <h1 class="mb-4">Privacy Policy</h1>
                    <p><strong>Effective Date:</strong> 24/09/2023</p>

                    <p>Welcome to Neighbrsnook,</p>

                    <p>Neighbrsnook Private Limited (“Company”, “us”, “we”, or “our”) operates and owns the website ‘www.Neighbrsnook.com’ (“Website”) and the mobile application available on any online app store- ‘Neighbrsnook’ (“App”). The Website and the App shall collectively be referred to as the “Platform”.</p>

                    <p>We have laid down a policy (our “Privacy Policy”) explaining how we collect, use, disclose, and protect information that applies to our Platform, and your choices about the collection and use of your information.</p>

                    <p>This policy sets out how We use the information that we collect about you when you use the Platform. This policy also explains the choices that you can make about the way that we use your information.</p>

                    <p>Please note that by using the Platform, you are consenting to the collection and use of your information by us. If you wish to withdraw consent, please refer to Clause 9 of this Privacy Policy.</p>

                    <h5 class="fw-bold mt-4">1. Definitions</h5>

                    <p>For the purposes of this Privacy Policy, the capitalized terms shall have the meaning as ascribed to them hereinafter. Any capitalized terms not mentioned herein shall have the meaning as ascribed to them under the Terms:</p>

                    <p>1.1) “Personal Data” means data about a natural person, which can be used to identify such person. For the purposes of this Privacy Policy, “Personal Data” shall mean to include Sensitive Personal Data or Information;</p>

                    <p>1.2) “Usage Data” shall mean data collected automatically- either generated by the use of the Platform or from the Platform infrastructure itself;</p>

                    <p>1.3) “Cookies” shall mean small pieces of data or information stored on your personal device (computer or mobile device);</p>

                    <p>1.4) “Public Authorities” shall mean any governmental, legislative, executive, judicial or administrative body, municipality or any national state, provincial, local or other authority (including non-governmental), regulatory authority, court, tribunal or arbitral tribunal (including any branch, agency or commission thereof), exercising powers conferred by applicable Law in India;</p>

                    <p>1.5) “Sensitive Personal Data or Information” shall have the same meaning as ascribed to it under Rule 3 of the Information Technology (Reasonable security practices and procedures and sensitive personal data or information) Rules, 2011; and</p>

                    <p>1.6) “User Content” shall mean to include any information relating to the user of the Platform as may be collected from user’s account and activities while using of Platform, including but not limited to Personal Data so collected, device information, location and network carrier.</p>

                    <h5 class="fw-bold mt-4">2. Information We Collect And Its Use</h5>

                    <p>We collect the following types of information about you:</p>

                    <p>2.1) Information you provide us directly: While using our Platform, we may ask you to provide us with certain personally identifiable information that can be used to contact or identify you. Personally identifiable information may include email address, phone number, Images, Videos, business name, first and last name, Cookies and Usage Data.</p>

                    <p>2.2) Collection of Usage Data: We may also collect information that your browser sends whenever you visit or access our Platform by or through your personal devices. This Usage Data, inter alia, may include information such as your computer’s Internet Protocol address (i.e., IP address), the pages of our Platform that you visit, the time and date of your visit, other diagnostic data. When you access the Platform with a mobile device, this Usage Data may include information such as the type of mobile device you use, your mobile device unique ID, your mobile operating system, the type of mobile Internet browser you use, unique device identifiers and other diagnostic data. All the information collected as Usage Data is collected automatically. Any information as detailed above as Usage Data is only indicative of the type of information being collected and shall not be taken as an exhaustive list.</p>

                    <p>2.3) Cookies Information: We use cookies and similar tracking technologies to track the activity on our Platform. Cookies are files with a small amount of data which may include an anonymous unique identifier. Cookies are sent to your browser from a website and stored on your device. Other tracking technologies are also used such as beacons, tags and scripts to collect and track information and to improve and analyse our Platform. You can instruct your browser to refuse all cookies or to indicate when a cookie is being sent. However, if you do not accept cookies, you may not be able to use some portions of our Platform.</p>

                    <h5 class="fw-bold mt-4">3. Use Of Data</h5>

                    <p>We use the collected data for following purposes:</p>

                    <p>3.1) To provide and maintain our Platform.</p>
                    <p>3.2) To notify you about changes to our Platform.</p>
                    <p>3.3) To allow you to participate in interactive features of our Platform when you choose to do so.</p>
                    <p>3.4) To provide customer support.</p>
                    <p>3.5) To gather analysis or valuable information so that we can improve our Platform.</p>
                    <p>3.6) To monitor the usage of our Platform.</p>
                    <p>3.7) To detect, prevent and address technical issues.</p>
                    <p>3.8) To communicate with you about promotional offers.</p>
                    <p>3.9) To fix errors and improve the usability and effectiveness of the Platform.</p>
                    <p>3.10) To analyse market trends for business plans, strategies, etc.</p>

                    <h5 class="fw-bold mt-4">4. Retention Of Data</h5>

                    <p>We will retain your Personal Data on our systems or with third parties only for as long as is necessary for the purposes set out in this Privacy Policy. We will retain and use your Personal Data to the extent necessary to comply with our legal obligations (for example, if we are required to retain your data to comply with applicable laws, resolve disputes and enforce our legal agreements and policies).</p>

                    <p>Following deactivation of your user account, we may retain your profile information and User Content for a period of 180 days from such deactivation. In particular, we may retain your information for the purpose of compliance with legal and audit obligations, and for backup and archival purposes.</p>

                    <p>We will also retain Usage Data for internal analysis purposes. Usage Data is generally retained for a shorter period of time, except when this data is used to strengthen the security or to improve the functionality of our Platform, or we are legally obligated to retain this data for longer time periods.</p>

                    <h5 class="fw-bold mt-4">5. Transfer Of Data</h5>

                    <p>Your information, including Personal Data, may be transferred to — and maintained on — computers located outside of your state, province, or other governmental jurisdiction where the data protection laws may differ from those of your jurisdiction. Please note that we transfer and store the data, including Personal Data, through a cloud server located at Mumbai, Maharashtra, India and process it there. Your consent to this Privacy Policy followed by your submission of such information represents your agreement to that transfer.</p>

                    <p>We take all the steps reasonably necessary to ensure that your data is treated securely and in accordance with this Privacy Policy and no transfer of your Personal Data will take place to an organisation or a country unless there are adequate controls in place including the security of your data and other personal information.</p>

                    <p>Although, we keep your information safe and do not transfer the data without consent, there may be certain instances, where we might have to transfer your information as per the standard procedures. Few of such instances have been detailed below:</p>

                    <p>5.1) Transfer of data in certain cases: If we are involved in a merger, acquisition or asset sale, your Personal Data may be transferred. We will provide notice before your Personal Data is transferred and becomes subject to a different Privacy Policy.</p>

                    <p>5.2) Disclosure for Law Enforcement: Under certain circumstances, we may be required to disclose your information if required to do so by any applicable laws or in response to valid requests by any Public Authorities.</p>

                    <p>5.3) Disclosure in Good Faith:</p>

                    <p>We may disclose your Personal Data where we believe that such action is necessary in good faith to:</p>

                    <p>5.3.1) To comply with a legal obligation.</p>
                    <p>5.3.2) To protect and defend our rights or property.</p>
                    <p>5.3.3) To prevent or investigate possible wrongdoing in connection with the Platform.</p>
                    <p>5.3.4) To protect the personal safety of users of the Platform or the public.</p>
                    <p>5.3.5) To protect against legal liability.</p>

                    <hr>

                    <h3 class="mt-4">6. Security of Data</h3>
                    <p>
                        The security of your data is important to us but remember that no method of transmission over the Internet or method of electronic storage is 100% secure. While we strive to use commercially acceptable means to protect your Personal Data, we cannot guarantee its absolute security.

                        You have the right to complain to the National Data Protection Authority about our collection and use of your Personal Data. For more information, please contact the National Data Protection Authority, India.
                    </p>

                    <hr>

                    <h3 class="mt-4">7. Media Access & Usage</h3>
                    <p>
                        Neighbrsnook requests access to images and videos solely for the purpose of allowing users to upload content within the app, including business listings, community posts, market, groups and profile updates etc
                    </p>
                    <p>7.3.1) The app only accesses images or videos that the user explicitly selects via the system picker.</p>
                    <p>7.3.2) Neighbrsnook does not scan, collect, or store media files beyond what is uploaded by the user.</p>
                    <p>7.3.3) To prevent or investigate possible wrongdoing in connection with the Platform.</p>
                    <p>7.3.4) No media files are accessed in the background.</p>
                    <p>7.3.5) Users have full control over uploaded content and can delete it anytime.</p>

                    <P>By granting media permissions, you enable features like business image uploads and community content sharing. However, permission is not required for general app usage unless the user chooses to upload media.</P>
                    <hr>

                    <h3 class="mt-4">8. Sharing Of Data</h3>

                    <h5>8.1) Platform Providers</h5>
                    <p>
                        We may employ third party companies and individual to facilitate our Platform (“Service Providers”),
                        provide services on our behalf, perform Platform-related services or assist us in analysing how our
                        Platform is used.<br><br>

                        These Service Providers may collect your Personal Data. The Personal Data collected by the Service
                        Providers shall be governed by their respective privacy policies and We are not liable with regards
                        to such Personal Data.
                    </p>

                    <h5>8.2) Analytics</h5>
                    <p>
                        We may use third-party Service Providers to monitor and analyse the use of our Platform.
                    </p>

                    <h5>8.2.1) Google Firebase</h5>
                    <p>
                        Google Firebase is a mobile and web application development tool with in-built web analytics offered
                        by Google that tracks and reports website traffic. Google uses the data collected to track and
                        monitor the use of our Platform. This data may be shared with other Google platforms. Google may
                        use the collected data to contextualise and personalise the ads of its own advertising network.
                        For more information on the privacy practices of Google, please visit the Google Privacy & Terms
                        web page: Google Privacy
                    </p>

                    <hr>

                    <h3 class="mt-4">9. Opting Out Procedure</h3>
                    <p>
                        You can opt out of collection or use of any Personal Data by Our Platform. To withdraw consent for
                        collection and usage of Personal Data, please email us at
                        <a href="mailto:info@neighbrsnook.com">info@neighbrsnook.com</a>
                        with subject as delete my account or visit our website and go to delete account page to request for that.
                        It may take up to 15 (fifteen) days to process your request.
                    </p>

                    <hr>

                    <h3 class="mt-4">10. Children’s Privacy</h3>
                    <p>
                        We do not knowingly collect or solicit personal information from children under the age of 13 years.
                        The Platform does not allow approval of registration of users under the age of 13 years. Parents or
                        guardians who believe their child has submitted personal information to our platform can use the
                        report facility in our application to request deletion of this data. They can also contact us at
                        <a href="mailto:info@neighbrsnook.com">info@neighbrsnook.com</a>.
                        We are committed to protecting children’s privacy and complying with the Children’s Online Privacy
                        Protection Act (COPPA).
                    </p>

                    <hr>

                    <h3 class="mt-4">11. Links To Third Party Websites</h3>
                    <p>
                        If you click on one of the links to third party websites, you may be taken to websites we do not control.
                        This Privacy Policy does not apply to the privacy practices of those websites. Read the privacy policy of
                        other websites carefully. We are not responsible for these third-party sites.
                    </p>

                    <hr>

                    <h3 class="mt-4">12. Any Updates to this Privacy Policy</h3>
                    <p>
                        We will let you know via email and/or a prominent notice on our Platform, prior to the change becoming
                        effective and update the “Effective Date” at the top of this Privacy Policy. Please review this Privacy
                        Policy periodically for any changes. Changes to this Privacy Policy are effective when they are posted
                        on this page.
                    </p>

                    <hr>

                    <h3 class="mt-4">13. Contact Us</h3>
                    <p>
                        For any questions about this Privacy Policy, please contact our grievance redressal officer at the details
                        given below:<br><br>

                        Name: Ms Pallavi Kanungo<br>
                        Designation: CEO<br>
                        Email: <a href="mailto:pallavi@neighbrsnook.com">pallavi@neighbrsnook.com</a>
                    </p>

                </div>
            </div>
        </div>

    </div>
</section>

@endsection