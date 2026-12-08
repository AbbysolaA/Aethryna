<footer class="site-footer">
    <div class="footer-top">
        <div class="footer-container">
            <div class="footer-grid">
                <!-- Brand Info -->
                <div class="footer-brand">
                    <div class="footer-logo">
                        <img src="{{ asset('images/logo_white.png') }}" alt="Skills Co-op">
                    </div>
                    <p class="brand-desc">
                        Widening access to digital skills and meaningful career progression for underserved communities.
                        Join us in widening access to digital careers.
                    </p>
                    {{-- Derived from organisation.same_as, not hard-coded:
                         these icons had drifted onto dead handles while the
                         config said something else again. One list now. --}}
                    <div class="social-links">
                        @foreach (config('organisation.same_as', []) as $profileUrl)
                            @php $network = match (true) {
                                str_contains($profileUrl, 'linkedin.com')  => ['icon' => 'fab fa-linkedin-in', 'name' => 'LinkedIn'],
                                str_contains($profileUrl, 'instagram.com') => ['icon' => 'fab fa-instagram', 'name' => 'Instagram'],
                                str_contains($profileUrl, 'tiktok.com')    => ['icon' => 'fab fa-tiktok', 'name' => 'TikTok'],
                                str_contains($profileUrl, 'youtube.com')   => ['icon' => 'fab fa-youtube', 'name' => 'YouTube'],
                                str_contains($profileUrl, 'facebook.com')  => ['icon' => 'fab fa-facebook-f', 'name' => 'Facebook'],
                                default => null,
                            }; @endphp
                            @if ($network)
                                <a href="{{ $profileUrl }}" class="social-icon" target="_blank" rel="noopener"
                                   aria-label="Skills Co-op on {{ $network['name'] }}"><i class="{{ $network['icon'] }}"></i></a>
                            @endif
                        @endforeach
                    </div>
                </div>

                {{-- Two short groups rather than one Quick Links column that
                     had grown to eleven and stopped being quick. Split the
                     same way the header splits: pages you read, then ways to
                     take part, so the footer and the nav teach the same map
                     of the site. --}}
                <div class="footer-links">
                    <h4>Explore</h4>
                    <ul>
                        <li><a href="{{ route('home') }}">Home</a></li>
                        <li><a href="{{ route('about') }}">About Us</a></li>
                        <li><a href="{{ route('pathway') }}">Transformation Pathway</a></li>
                        <li><a href="{{ route('impact') }}">Our Impact</a></li>
                        <li><a href="{{ route('stories') }}">Success Stories</a></li>
                        <li><a href="{{ route('sessions') }}">Sessions & Events</a></li>
                        <li><a href="{{ route('blog.index') }}">Blog</a></li>
                    </ul>
                </div>

                <div class="footer-links">
                    <h4>Get Involved</h4>
                    <ul>
                        <li><a href="{{ route('partners') }}">Partner with Us</a></li>
                        <li><a href="{{ route('mentors') }}">Become a Mentor</a></li>
                        <li><a href="{{ route('volunteer.apply') }}">Volunteer with Us</a></li>
                        <li><a href="{{ route('referral.create') }}">Refer Someone</a></li>
                        {{-- Footers are where people look for a jobs link, but
                             only worth showing while there is one to click. --}}
                        @if (\App\Models\VolunteerRole::paid()->acceptingApplications()->exists())
                            <li><a href="{{ route('careers.index') }}">Careers</a></li>
                        @endif
                    </ul>
                </div>

                <!-- Programs -->
                <div class="footer-links">
                    <h4>Learning Tracks</h4>
                    <ul>
                        {{-- The five founding tracks, each at its real page
                             rather than the old #fragment anchors, which
                             pointed at fragments that do not exist. --}}
                        <li><a href="{{ route('programs.show', 'project-management') }}">Project Management and Delivery</a></li>
                        <li><a href="{{ route('programs.show', 'product-management') }}">Product Management</a></li>
                        <li><a href="{{ route('programs.show', 'data-analytics') }}">Data and AI Analytics</a></li>
                        <li><a href="{{ route('programs.show', 'ui-ux-design') }}">Product Design and Marketing</a></li>
                        <li><a href="{{ route('programs.show', 'software-development-foundations') }}">Software Development</a></li>
                        {{-- AI Labs sits with the learning rather than in
                             Explore: it is a thing you do here, not a page
                             about us. --}}
                        <li><a href="{{ route('ai-labs') }}">AI Labs</a></li>
                    </ul>
                </div>

                <!-- Contact Info -->
                <div class="footer-contact">
                    <h4>Contact Us</h4>
                    <div class="contact-item">
                        <i class="fas fa-envelope"></i>
                        <span>hello@skillscoop.org</span>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-globe"></i>
                        <span>skillscoop.org</span>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>Liverpool, United Kingdom</span>
                    </div>
                    <div class="newsletter">
                        <div class="newsletter-label">
                            <i class="fas fa-paper-plane"></i>
                            <p>Join our waitlist</p>
                        </div>
                        @if (session('waitlist_success'))
                            <p class="newsletter-success">
                                <i class="fas fa-check-circle"></i> {{ session('waitlist_success') }}
                            </p>
                        @else
                            <form class="newsletter-form" action="{{ route('waitlist.store') }}" method="POST">
                                @csrf
                                <div style="position:absolute; left:-9999px;" aria-hidden="true"><label for="wl_reference">Reference</label><input id="wl_reference" name="wl_reference" type="text" tabindex="-1" autocomplete="off"></div>
                                <label for="footer-waitlist-email" class="sr-only">Your email address</label>
                                <input type="email" id="footer-waitlist-email" name="email" placeholder="Your email address" required>
                                <button type="submit" aria-label="Join the waitlist"><i class="fas fa-paper-plane" aria-hidden="true"></i></button>
                            </form>
                            @error('email')
                                <p class="newsletter-error">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="footer-container">

            {{-- Social Enterprise UK certification.
                 Renders nothing until the file is in place, so the footer
                 never shows a broken image while the asset is pending.
                 The white plate is because the mark is black artwork and the
                 footer is near-black; it works for the reversed variant too. --}}
            @if (file_exists(public_path('images/certified-social-enterprise.png')))
                <div class="footer-accreditation">
                    <a href="https://www.socialenterprise.org.uk/" target="_blank" rel="noopener"
                       aria-label="Certified Social Enterprise, awarded by Social Enterprise UK">
                        <img src="{{ asset('images/certified-social-enterprise.png') }}"
                             alt="Certified Social Enterprise, Business for Good"
                             width="96" height="96" loading="lazy">
                    </a>
                    <p>Certified Social Enterprise</p>
                </div>
            @endif

            <p class="company-details">
                Skills Co-op is the trading name of <strong>Aethryna Digital Skills Co-op CIC</strong>, a Community Interest Company registered in England and Wales. Company No. <strong>17007317</strong>. Registered office: Unit A 82 James Carter Road, Mildenhall, United Kingdom IP28 7DE.
                {{-- Crawlable link to the founder's own site. Paired with the
                     link back from there, it associates the person entity with
                     the organisation entity, which is what a search for her
                     name needs in order to surface this organisation. --}}
                Founded by <a href="https://abisolaareola.com" rel="noopener" class="company-founder-link">Abisola Areola</a>.
            </p>
            <div class="bottom-content">
                <p>&copy; {{ date('Y') }} Skills Co-op. All Rights Reserved.</p>
                <div class="legal-links">
                    <a href="{{ route('privacy') }}">Privacy Policy</a>
                    <a href="{{ route('terms') }}">Terms of Service</a>
                    <a href="{{ route('cookies') }}">Cookie Policy</a>
                    <a href="{{ route('acceptable-use') }}">Acceptable Use</a>
                </div>
            </div>
        </div>
    </div>
</footer>

<style>
    .site-footer {
        background: var(--black);
        color: var(--light);
        padding-top: 5rem;
        position: relative;
        z-index: 10;
    }

    .footer-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 2rem;
    }

    .footer-grid {
        display: grid;
        grid-template-columns: 1.8fr 1fr 1fr 1.1fr 1.3fr;
        gap: 3rem;
        padding-bottom: 4rem;
    }

    /* Laptop step. At 1280px the 1fr columns computed to ~183px, so the
       longer track names wrapped onto three lines. */
    @media (max-width: 1280px) {
        .footer-grid {
            gap: 2rem;
            grid-template-columns: 1.5fr 1fr 1fr 1.1fr 1.3fr;
        }
    }

    /* Long addresses and emails must not push the layout wider. */
    .contact-item span,
    .footer-links a {
        overflow-wrap: anywhere;
    }

    .footer-logo img {
        height: 50px;
        margin-bottom: 1.5rem;
    }

    .brand-desc {
        color: rgba(245, 245, 245, 0.7);
        line-height: 1.8;
        margin-bottom: 2rem;
        font-size: 0.95rem;
    }

    .social-links {
        display: flex;
        gap: 1rem;
    }

    .social-icon {
        width: 44px;
        height: 44px;
        background: rgba(255, 255, 255, 0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        color: var(--white);
        text-decoration: none;
        transition: var(--transition);
    }

    .social-icon:hover {
        background: var(--gold);
        color: var(--black);
        transform: translateY(-5px);
    }

    .footer-links h4,
    .footer-contact h4 {
        color: var(--gold);
        font-size: 1.2rem;
        font-weight: 700;
        margin-bottom: 2rem;
        position: relative;
    }

    .footer-links h4::after,
    .footer-contact h4::after {
        content: '';
        position: absolute;
        bottom: -8px;
        left: 0;
        width: 30px;
        height: 2px;
        background: var(--teal);
    }

    .footer-links ul {
        list-style: none;
        padding: 0;
    }

    .footer-links li {
        margin-bottom: 1rem;
    }

    .footer-links a {
        color: rgba(245, 245, 245, 0.7);
        text-decoration: none;
        transition: var(--transition);
        font-size: 0.95rem;
        display: inline-block;
        padding: 4px 0;
    }

    .footer-links a:hover {
        color: var(--teal);
        padding-left: 5px;
    }

    .contact-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1.5rem;
        color: rgba(245, 245, 245, 0.7);
    }

    .contact-item i {
        color: var(--teal);
    }

    .newsletter {
        margin-top: 2rem;
    }

    .newsletter-label {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1rem;
        color: rgba(245, 245, 245, 0.9);
        font-family: 'Outfit', sans-serif;
    }

    .newsletter-label i {
        color: var(--teal);
        width: 16px;
        text-align: center;
        font-size: 0.9rem;
    }

    .newsletter-label p {
        margin: 0;
        font-weight: 600;
        font-size: 1rem;
        line-height: 1;
        letter-spacing: 0.5px;
    }

    .newsletter-form {
        display: flex;
        align-items: center;
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.1);
        padding: 0.3rem;
        border-radius: 50px;
    }

    .newsletter-form input {
        background: transparent;
        border: none;
        padding: 0.6rem 1rem;
        color: white;
        width: 100%;
        outline: none;
    }

    .newsletter-form button {
        background: var(--teal);
        color: white;
        border: none;
        width: 46px;
        height: 44px;
        border-radius: 50%;
        cursor: pointer;
        transition: var(--transition);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .newsletter-success {
        display: flex;
        align-items: center;
        gap: 8px;
        background: rgba(3, 139, 137, 0.15);
        border: 1px solid rgba(3, 139, 137, 0.4);
        border-radius: 10px;
        padding: 12px 16px;
        color: #d9f2f0;
        font-size: 0.9rem;
        line-height: 1.5;
        margin: 0;
    }

    .newsletter-success i {
        color: var(--teal);
        flex-shrink: 0;
    }

    .newsletter-error {
        color: #ffb4a8;
        font-size: 0.82rem;
        margin: 8px 0 0;
    }

    .newsletter-form button:hover {
        background: var(--gold);
        color: var(--black);
    }

    .footer-bottom {
        background: rgba(0, 0, 0, 0.2);
        padding: 2rem 0;
        border-top: 1px solid rgba(255, 255, 255, 0.05);
    }

    .footer-accreditation {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.65rem;
        margin: 0 auto 1.75rem;
    }

    .footer-accreditation a {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 104px;
        height: 104px;
        background: #ffffff;
        border-radius: 50%;
        padding: 4px;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .footer-accreditation a:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.35);
    }

    .footer-accreditation a:focus-visible {
        outline: 2px solid var(--gold, #E8B647);
        outline-offset: 4px;
    }

    .footer-accreditation img {
        width: 96px;
        height: 96px;
        border-radius: 50%;
        display: block;
    }

    .footer-accreditation p {
        margin: 0;
        font-size: 0.78rem;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        color: rgba(245, 245, 245, 0.55);
    }

    .company-details {
        color: rgba(245, 245, 245, 0.55);
        font-size: 0.85rem;
        line-height: 1.7;
        max-width: 900px;
        margin: 0 auto 1.5rem;
        text-align: center;
        padding-bottom: 1.5rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    }

    .company-details strong {
        color: rgba(245, 245, 245, 0.8);
        font-weight: 700;
    }

    .company-founder-link {
        color: rgba(245, 245, 245, 0.8);
        font-weight: 700;
        text-decoration: underline;
        text-underline-offset: 2px;
    }

    .company-founder-link:hover {
        color: var(--gold, #E8B647);
    }

    .bottom-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.9rem;
        color: rgba(245, 245, 245, 0.5);
    }

    .legal-links {
        display: flex;
        gap: 2rem;
    }

    .legal-links a {
        color: rgba(245, 245, 245, 0.5);
        text-decoration: none;
        transition: var(--transition);
    }

    .legal-links a:hover {
        color: var(--teal);
    }

    @media (max-width: 992px) {
        .footer-grid {
            grid-template-columns: 1fr 1fr;
        }
    }

    @media (max-width: 576px) {
        .footer-grid {
            grid-template-columns: 1fr;
            gap: 3rem;
        }

        .bottom-content {
            flex-direction: column;
            gap: 1rem;
            text-align: center;
        }
    }
</style>
