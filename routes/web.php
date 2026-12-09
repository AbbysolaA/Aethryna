<?php

use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CareersController;
use App\Http\Controllers\JobApplicationController;
use App\Http\Controllers\SpeakerApplicationController;
use App\Http\Controllers\DiscoverySessionController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\VolunteerApplicationController;
use App\Http\Controllers\VolunteerController;
use App\Http\Controllers\WaitlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/pathway', [PageController::class, 'pathway'])->name('pathway');
Route::get('/programs', [PageController::class, 'programs'])->name('programs');
// One page per course. Declared after the literal /programs so the list keeps
// the bare path, and bound on the slug the pathways already carry.
Route::get('/programs/{pathway}', [PageController::class, 'program'])->name('programs.show');
Route::get('/impact', [PageController::class, 'impact'])->name('impact');
Route::get('/stories', [PageController::class, 'stories'])->name('stories');

// Sessions & Events
Route::get('/sessions', [PageController::class, 'sessions'])->name('sessions');
// Rate-limited: each registration sends a confirmation email, so an
// unlimited form is a way to make the site email strangers.
Route::post('/sessions/register', [PageController::class, 'registerSession'])
    ->middleware('throttle:session-register')
    ->name('sessions.register');
Route::get('/sessions/{panelSession}/calendar', [PageController::class, 'sessionCalendar'])->name('sessions.calendar');
Route::post('/sessions/{panelSession}/prompts', [\App\Http\Controllers\SessionPromptController::class, 'unlock'])
    ->middleware('throttle:10,60')
    ->name('sessions.prompts.unlock');
// Every session's prompts in one place. Bodies show only for sessions the
// visitor has unlocked, same rule and same cookie as the session pages.
Route::get('/prompts', [\App\Http\Controllers\PromptLibraryController::class, 'index'])->name('prompts.library');
// Declared after /sessions/register so the literal path is matched first and
// a panel can never be looked up by the slug "register".
Route::get('/sessions/{panelSession}', [PageController::class, 'session'])->name('sessions.show');

// The Community Discovery Session has its own page rather than living under
// /sessions/{slug}, because this URL goes on printed flyers and gets read out
// loud. It needs to survive being typed from memory.
Route::get('/discovery-session', [DiscoverySessionController::class, 'show'])->name('discovery-session');
Route::post('/discovery-session', [DiscoverySessionController::class, 'register'])
    ->middleware('throttle:discovery-register')
    ->name('discovery-session.register');

/*
 * Paid vacancies, kept apart from /volunteer/apply.
 *
 * That page lists unpaid roles and its form asks for availability and takes no
 * CV, which is the wrong set of questions for a salaried job — and a vacancy in
 * that dropdown would route a jobseeker into the volunteer pipeline.
 *
 * /careers is the URL people guess, type and link to, and the one job boards
 * and search engines look for.
 */
// ── Blog ─────────────────────────────────────────────────────────────────────
// Written for the searches the keyword research surfaced: questions, answered
// as articles. /blog/feed is declared before the slug route so "feed" cannot
// be mistaken for a post.
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::post('/blog/subscribe', [BlogController::class, 'subscribe'])
    ->middleware('throttle:6,1')
    ->name('blog.subscribe');
// GET for the human clicking the footer link, POST for mail clients' own
// one-click unsubscribe buttons (RFC 8058), which send no CSRF token; the
// route is exempted in bootstrap/app.php like the assessment unsubscribe.
Route::match(['get', 'post'], '/blog/unsubscribe/{token}', [BlogController::class, 'unsubscribe'])
    ->where('token', '[A-Za-z0-9]{20,64}')
    ->name('blog.unsubscribe');
Route::get('/blog/feed', [BlogController::class, 'feed'])->name('blog.feed');
Route::get('/blog/{post}', [BlogController::class, 'show'])->name('blog.show');

Route::get('/careers', [CareersController::class, 'index'])->name('careers.index');
Route::get('/careers/{role}', [CareersController::class, 'show'])->name('careers.show');
// Applying happens on the vacancy page itself rather than by composing an
// email. The application lands as a record an admin works through, and the
// applicant gets a confirmation instead of silence.
Route::post('/careers/{role}/apply', [JobApplicationController::class, 'store'])
    ->middleware('throttle:job-apply')
    ->name('careers.apply');

// Speaking at our sessions. Its own URL because it gets shared and read out
// loud, same reasoning as /discovery-session.
Route::get('/apply-to-speak', [SpeakerApplicationController::class, 'create'])->name('speakers.apply');
Route::post('/apply-to-speak', [SpeakerApplicationController::class, 'store'])
    ->middleware('throttle:speak-apply')
    ->name('speakers.apply.store');
Route::get('/apply-to-speak/thanks', [SpeakerApplicationController::class, 'thanks'])->name('speakers.apply.thanks');

// Waitlist
Route::post('/waitlist', [WaitlistController::class, 'store'])
    ->middleware('throttle:6,10')
    ->name('waitlist.store');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // /admin on its own 404'd. It now lands on the dashboard, and because it
    // sits inside this group a signed-out visitor is sent to login first and
    // returned here afterwards, which makes /admin a usable way in.
    Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('home');

    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');
    Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
    Route::get('/content', [AdminController::class, 'content'])->name('content');

    // Staff and access. Admin, coach, mentor and safeguarding all reach other
    // people's records, so none of them can be self-served. Invited here; the
    // invitee sets their own password and no admin ever sees it.
    Route::get('/staff', [\App\Http\Controllers\Admin\StaffInviteController::class, 'index'])
        ->name('staff.index');
    Route::get('/staff/invite', [\App\Http\Controllers\Admin\StaffInviteController::class, 'create'])
        ->name('staff.create');
    Route::post('/staff/invite', [\App\Http\Controllers\Admin\StaffInviteController::class, 'store'])
        ->name('staff.store');
    Route::post('/staff/{user}/resend', [\App\Http\Controllers\Admin\StaffInviteController::class, 'resend'])
        ->name('staff.resend');
    Route::patch('/staff/{user}', [\App\Http\Controllers\Admin\StaffInviteController::class, 'update'])
        ->name('staff.update');

    // Volunteering roster: extend offers, track onboarding returns, close out
    // finished engagements. Mentor recruitment runs through here too.
    Route::get('/volunteers', [\App\Http\Controllers\Admin\VolunteerAdminController::class, 'index'])
        ->name('volunteers.index');
    Route::get('/volunteers/offer', [\App\Http\Controllers\Admin\VolunteerAdminController::class, 'create'])
        ->name('volunteers.create');
    Route::post('/volunteers/offer', [\App\Http\Controllers\Admin\VolunteerAdminController::class, 'store'])
        ->name('volunteers.store');
    Route::patch('/volunteers/{engagement}', [\App\Http\Controllers\Admin\VolunteerAdminController::class, 'update'])
        ->name('volunteers.update');
    // Mis-sent offers, withdrawn ones and test data. Cascades logged hours.
    Route::delete('/volunteers/{engagement}', [\App\Http\Controllers\Admin\VolunteerAdminController::class, 'destroy'])
        ->name('volunteers.destroy');
    // Turn an application into an offer. Separate from store() because the
    // engagement already exists; this only mints the token and sends the email.
    // Applicant CVs sit on a disk the web server does not serve, so this is the
    // only way to one. Inside the admin group, so it is already behind auth.
    Route::get('/volunteers/{engagement}/cv', [\App\Http\Controllers\Admin\VolunteerAdminController::class, 'downloadCv'])
        ->name('volunteers.cv');

    // Applications for paid roles, and pitches to speak. Same private disk
    // rule for their files: these routes are the only way to them.
    Route::get('/job-applications', [\App\Http\Controllers\Admin\JobApplicationAdminController::class, 'index'])
        ->name('job-applications.index');
    Route::patch('/job-applications/{application}', [\App\Http\Controllers\Admin\JobApplicationAdminController::class, 'update'])
        ->name('job-applications.update');
    Route::get('/job-applications/{application}/cv', [\App\Http\Controllers\Admin\JobApplicationAdminController::class, 'downloadCv'])
        ->name('job-applications.cv');

    Route::get('/speaker-applications', [\App\Http\Controllers\Admin\SpeakerApplicationAdminController::class, 'index'])
        ->name('speaker-applications.index');
    Route::get('/speaker-applications/{application}', [\App\Http\Controllers\Admin\SpeakerApplicationAdminController::class, 'show'])
        ->name('speaker-applications.show');
    Route::patch('/speaker-applications/{application}', [\App\Http\Controllers\Admin\SpeakerApplicationAdminController::class, 'update'])
        ->name('speaker-applications.update');
    Route::post('/speaker-applications/{application}/reply', [\App\Http\Controllers\Admin\SpeakerApplicationAdminController::class, 'reply'])
        ->name('speaker-applications.reply');
    Route::get('/speaker-applications/{application}/pitch', [\App\Http\Controllers\Admin\SpeakerApplicationAdminController::class, 'downloadPitch'])
        ->name('speaker-applications.pitch');
    Route::get('/speaker-applications/{application}/headshot', [\App\Http\Controllers\Admin\SpeakerApplicationAdminController::class, 'downloadHeadshot'])
        ->name('speaker-applications.headshot');
    Route::get('/speaker-applications/{application}/headshot-preview', [\App\Http\Controllers\Admin\SpeakerApplicationAdminController::class, 'headshotPreview'])
        ->name('speaker-applications.headshot-preview');

    Route::get('/volunteers/{engagement}/extend', [\App\Http\Controllers\Admin\VolunteerAdminController::class, 'extendForm'])
        ->name('volunteers.extend.form');
    Route::post('/volunteers/{engagement}/extend', [\App\Http\Controllers\Admin\VolunteerAdminController::class, 'extend'])
        ->name('volunteers.extend');

    // Volunteer positions. Roles are database rows so a new position can be
    // posted without a deploy. Bound by slug.
    Route::get('/volunteer-roles', [\App\Http\Controllers\Admin\VolunteerRoleAdminController::class, 'index'])
        ->name('volunteer-roles.index');
    Route::get('/volunteer-roles/create', [\App\Http\Controllers\Admin\VolunteerRoleAdminController::class, 'create'])
        ->name('volunteer-roles.create');
    Route::post('/volunteer-roles', [\App\Http\Controllers\Admin\VolunteerRoleAdminController::class, 'store'])
        ->name('volunteer-roles.store');
    Route::get('/volunteer-roles/{role}/edit', [\App\Http\Controllers\Admin\VolunteerRoleAdminController::class, 'edit'])
        ->name('volunteer-roles.edit');
    Route::patch('/volunteer-roles/{role}', [\App\Http\Controllers\Admin\VolunteerRoleAdminController::class, 'update'])
        ->name('volunteer-roles.update');
    Route::delete('/volunteer-roles/{role}', [\App\Http\Controllers\Admin\VolunteerRoleAdminController::class, 'destroy'])
        ->name('volunteer-roles.destroy');

    // Approving a submitted blog post. In the admin group, not the editor
    // group: pressing publish is exactly the power the writer role lacks.
    Route::post('/posts/{post}/publish', [\App\Http\Controllers\Admin\PostAdminController::class, 'publish'])
        ->name('posts.publish');

    // The blog admin lives in its own group further down: it takes the
    // 'editor' middleware rather than 'admin', so a content writer can hold
    // the posts screens and nothing else.

    // Onboarding pack. Uploads land on a private disk; the welcome email lists
    // whatever is active here, in sort order.
    Route::get('/volunteer-documents', [\App\Http\Controllers\Admin\VolunteerDocumentAdminController::class, 'index'])
        ->name('volunteer-documents.index');
    Route::post('/volunteer-documents', [\App\Http\Controllers\Admin\VolunteerDocumentAdminController::class, 'store'])
        ->name('volunteer-documents.store');
    Route::patch('/volunteer-documents/{document}', [\App\Http\Controllers\Admin\VolunteerDocumentAdminController::class, 'update'])
        ->name('volunteer-documents.update');
    Route::delete('/volunteer-documents/{document}', [\App\Http\Controllers\Admin\VolunteerDocumentAdminController::class, 'destroy'])
        ->name('volunteer-documents.destroy');

    // Completed assessments: the list, one assessment in full, CSV, and a real
    // delete. The reports table linked to href="#" and its delete button was a
    // confirm() dialog that told you to contact support.
    Route::get('/assessments', [\App\Http\Controllers\Admin\AssessmentAdminController::class, 'index'])
        ->name('assessments.index');
    Route::get('/assessments/export', [\App\Http\Controllers\Admin\AssessmentAdminController::class, 'export'])
        ->name('assessments.export');
    Route::get('/assessments/{assessment}', [\App\Http\Controllers\Admin\AssessmentAdminController::class, 'show'])
        ->name('assessments.show');
    Route::delete('/assessments/{assessment}', [\App\Http\Controllers\Admin\AssessmentAdminController::class, 'destroy'])
        ->name('assessments.destroy');

    // The Sessions. Panels are database rows, so a new one goes up without a
    // deploy; before this they were seeder files. Bound by slug to match the
    // public URL.
    Route::get('/panels', [\App\Http\Controllers\Admin\PanelAdminController::class, 'index'])
        ->name('panels.index');
    Route::get('/panels/create', [\App\Http\Controllers\Admin\PanelAdminController::class, 'create'])
        ->name('panels.create');
    Route::post('/panels', [\App\Http\Controllers\Admin\PanelAdminController::class, 'store'])
        ->name('panels.store');
    Route::get('/panels/{panel}/edit', [\App\Http\Controllers\Admin\PanelAdminController::class, 'edit'])
        ->name('panels.edit');
    Route::patch('/panels/{panel}', [\App\Http\Controllers\Admin\PanelAdminController::class, 'update'])
        ->name('panels.update');
    Route::delete('/panels/{panel}', [\App\Http\Controllers\Admin\PanelAdminController::class, 'destroy'])
        ->name('panels.destroy');

    // The prompts behind each session's live builds.
    Route::post('/panels/{panel}/prompts', [\App\Http\Controllers\Admin\SessionPromptAdminController::class, 'store'])
        ->name('prompts.store');
    Route::patch('/prompts/{prompt}', [\App\Http\Controllers\Admin\SessionPromptAdminController::class, 'update'])
        ->name('prompts.update');
    Route::delete('/prompts/{prompt}', [\App\Http\Controllers\Admin\SessionPromptAdminController::class, 'destroy'])
        ->name('prompts.destroy');

    // Campaigns: every email to many people, previewed, tested and sent
    // from one board. campaigns:send delivers them a batch a minute.
    Route::get('/campaigns', [\App\Http\Controllers\Admin\CampaignAdminController::class, 'index'])
        ->name('campaigns.index');
    Route::get('/campaigns/{key}', [\App\Http\Controllers\Admin\CampaignAdminController::class, 'show'])
        ->name('campaigns.show');
    Route::get('/campaigns/{key}/preview', [\App\Http\Controllers\Admin\CampaignAdminController::class, 'preview'])
        ->name('campaigns.preview');
    Route::post('/campaigns/{key}/test', [\App\Http\Controllers\Admin\CampaignAdminController::class, 'test'])
        ->middleware('throttle:10,1')->name('campaigns.test');
    Route::post('/campaigns/{key}/send', [\App\Http\Controllers\Admin\CampaignAdminController::class, 'send'])
        ->name('campaigns.send');
    Route::post('/campaigns/{key}/cancel', [\App\Http\Controllers\Admin\CampaignAdminController::class, 'cancel'])
        ->name('campaigns.cancel');

    // Insights: what each speaker still owes, whether the audience comes
    // back, and how far people get. Read-only.
    Route::get('/speakers/tracker', [\App\Http\Controllers\Admin\InsightsAdminController::class, 'speakers'])
        ->name('speakers.tracker');
    Route::get('/insights/audience', [\App\Http\Controllers\Admin\InsightsAdminController::class, 'audience'])
        ->name('insights.audience');
    Route::get('/insights/funnels', [\App\Http\Controllers\Admin\InsightsAdminController::class, 'funnels'])
        ->name('insights.funnels');

    // Find anyone by name or address, and everything about them on one page.
    Route::get('/search', [\App\Http\Controllers\Admin\PersonSearchController::class, 'search'])
        ->middleware('throttle:120,1')->name('search');
    Route::get('/people/{email}', [\App\Http\Controllers\Admin\PersonSearchController::class, 'person'])
        ->where('email', '[^/]+')->name('people.show');

    // Partner briefs from /partners: matched to a track, reviewed, followed up.
    Route::get('/briefs', [\App\Http\Controllers\Admin\PartnerBriefAdminController::class, 'index'])
        ->name('briefs.index');
    Route::get('/briefs/{brief}', [\App\Http\Controllers\Admin\PartnerBriefAdminController::class, 'show'])
        ->name('briefs.show');
    Route::patch('/briefs/{brief}', [\App\Http\Controllers\Admin\PartnerBriefAdminController::class, 'update'])
        ->name('briefs.update');
    Route::post('/briefs/{brief}/notes', [\App\Http\Controllers\Admin\PartnerBriefAdminController::class, 'note'])
        ->name('briefs.note');
    Route::post('/briefs/{brief}/message', [\App\Http\Controllers\Admin\PartnerBriefAdminController::class, 'message'])
        ->middleware('throttle:20,1')->name('briefs.message');

    // Referrals from /refer: assigned, followed up, closed with a reason.
    Route::get('/referrals', [\App\Http\Controllers\Admin\ReferralAdminController::class, 'index'])
        ->name('referrals.index');
    Route::get('/referrals/{referral}', [\App\Http\Controllers\Admin\ReferralAdminController::class, 'show'])
        ->name('referrals.show');
    Route::patch('/referrals/{referral}', [\App\Http\Controllers\Admin\ReferralAdminController::class, 'update'])
        ->name('referrals.update');
    Route::post('/referrals/{referral}/notes', [\App\Http\Controllers\Admin\ReferralAdminController::class, 'note'])
        ->name('referrals.note');
    Route::post('/referrals/{referral}/message', [\App\Http\Controllers\Admin\ReferralAdminController::class, 'message'])
        ->middleware('throttle:20,1')->name('referrals.message');
    Route::post('/referrals/{referral}/remove-details', [\App\Http\Controllers\Admin\ReferralAdminController::class, 'removeDetails'])
        ->name('referrals.remove-details');

    // Contacts that did not reach EmailOctopus, and a retry.
    Route::get('/mailing-list-sync', [\App\Http\Controllers\Admin\EmailSyncAdminController::class, 'index'])
        ->name('sync.index');
    Route::post('/mailing-list-sync/retry', [\App\Http\Controllers\Admin\EmailSyncAdminController::class, 'retry'])
        ->middleware('throttle:6,1')->name('sync.retry');

    // Speakers are their own table because people return across panels.
    Route::get('/speakers', [\App\Http\Controllers\Admin\PanelAdminController::class, 'speakers'])
        ->name('speakers.index');
    Route::post('/speakers', [\App\Http\Controllers\Admin\PanelAdminController::class, 'storeSpeaker'])
        ->name('speakers.store');
    Route::get('/speakers/{speaker}/edit', [\App\Http\Controllers\Admin\PanelAdminController::class, 'editSpeaker'])
        ->name('speakers.edit');
    Route::patch('/speakers/{speaker}', [\App\Http\Controllers\Admin\PanelAdminController::class, 'updateSpeaker'])
        ->name('speakers.update');
    Route::post('/speakers/{speaker}/photo', [\App\Http\Controllers\Admin\PanelAdminController::class, 'speakerPhoto'])
        ->name('speakers.photo');
    Route::post('/speakers/{speaker}/panels', [\App\Http\Controllers\Admin\PanelAdminController::class, 'attachSpeakerToPanel'])
        ->name('speakers.attach');
    Route::delete('/speakers/{speaker}/panels/{panel}', [\App\Http\Controllers\Admin\PanelAdminController::class, 'detachSpeakerFromPanel'])
        ->name('speakers.detach');
    Route::delete('/speakers/{speaker}', [\App\Http\Controllers\Admin\PanelAdminController::class, 'destroySpeaker'])
        ->name('speakers.destroy');

    // Who registered for which panel, and who offered to speak.
    Route::get('/registrations', [\App\Http\Controllers\Admin\SessionRegistrationAdminController::class, 'index'])
        ->name('registrations.index');
    Route::post('/registrations/import', [\App\Http\Controllers\Admin\SessionRegistrationAdminController::class, 'import'])
        ->name('registrations.import');
    Route::get('/registrations/export', [\App\Http\Controllers\Admin\SessionRegistrationAdminController::class, 'export'])
        ->name('registrations.export');

    // Organisational risk register. Separate from safeguarding concerns: a
    // concern is an incident about a named person, a risk is an organisational
    // exposure.
    Route::get('/risks', [\App\Http\Controllers\RiskController::class, 'index'])->name('risks.index');
    Route::get('/risks/create', [\App\Http\Controllers\RiskController::class, 'create'])->name('risks.create');
    Route::post('/risks', [\App\Http\Controllers\RiskController::class, 'store'])->name('risks.store');
    Route::get('/risks/{risk}/edit', [\App\Http\Controllers\RiskController::class, 'edit'])->name('risks.edit');
    Route::patch('/risks/{risk}', [\App\Http\Controllers\RiskController::class, 'update'])->name('risks.update');
    Route::delete('/risks/{risk}', [\App\Http\Controllers\RiskController::class, 'destroy'])->name('risks.destroy');
    
    // Pathway Management
    Route::get('/content/pathway/create', [AdminController::class, 'createPathway'])->name('content.pathway.create');
    Route::post('/content/pathway', [AdminController::class, 'storePathway'])->name('content.pathway.store');
    Route::get('/content/pathway/{pathway}/edit', [AdminController::class, 'editPathway'])->name('content.pathway.edit');
    Route::put('/content/pathway/{pathway}', [AdminController::class, 'updatePathway'])->name('content.pathway.update');
    Route::delete('/content/pathway/{pathway}', [AdminController::class, 'destroyPathway'])->name('content.pathway.destroy');

    // Question Management
    Route::get('/content/question/create', [AdminController::class, 'createQuestion'])->name('content.question.create');
    Route::post('/content/question', [AdminController::class, 'storeQuestion'])->name('content.question.store');
    Route::get('/content/question/{question}/edit', [AdminController::class, 'editQuestion'])->name('content.question.edit');
    Route::put('/content/question/{question}', [AdminController::class, 'updateQuestion'])->name('content.question.update');
    Route::delete('/content/question/{question}', [AdminController::class, 'destroyQuestion'])->name('content.question.destroy');
});

// ── Accepting a staff invitation ─────────────────────────────────────────────
// Public and token-based, because the invitee has no way to sign in yet. The
// token is Laravel's password broker on a seven-day window rather than the
// sixty-minute reset one.
Route::get('/staff/invite/{token}', [\App\Http\Controllers\Auth\AcceptInviteController::class, 'show'])
    ->middleware('throttle:20,60')
    ->name('staff.invite.show');
Route::post('/staff/invite', [\App\Http\Controllers\Auth\AcceptInviteController::class, 'store'])
    ->middleware('throttle:10,60')
    ->name('staff.invite.store');

// ── Safeguarding review ──────────────────────────────────────────────────────
// The lead works through open concerns and records decisions against each one.
//
// Kept under the /admin prefix and the admin.safeguarding.* names it already
// had, so existing links and redirects still resolve, but gated on
// 'safeguarding' rather than 'admin'. Admins still pass. The point is that the
// safeguarding lead no longer has to be made a full admin, inheriting the user
// list and the risk register, in order to read concerns about named learners.
// The blog admin. Same pattern as safeguarding above: under the /admin
// prefix and admin.posts.* names, but gated by 'editor' rather than 'admin'.
// EditorMiddleware accepts admins too, so nothing is lost from the dashboard,
// while a content writer holds these six routes and no others.
Route::middleware(['auth', 'verified', 'editor'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/posts', [\App\Http\Controllers\Admin\PostAdminController::class, 'index'])
        ->name('posts.index');
    Route::get('/posts/create', [\App\Http\Controllers\Admin\PostAdminController::class, 'create'])
        ->name('posts.create');
    Route::post('/posts', [\App\Http\Controllers\Admin\PostAdminController::class, 'store'])
        ->name('posts.store');
    Route::get('/posts/{post}/edit', [\App\Http\Controllers\Admin\PostAdminController::class, 'edit'])
        ->name('posts.edit');
    Route::patch('/posts/{post}', [\App\Http\Controllers\Admin\PostAdminController::class, 'update'])
        ->name('posts.update');
    Route::delete('/posts/{post}', [\App\Http\Controllers\Admin\PostAdminController::class, 'destroy'])
        ->name('posts.destroy');

    // The shared picture library on the post form. The filename constraint
    // is the traversal guard: one plain path segment, nothing else.
    Route::post('/posts/images', [\App\Http\Controllers\Admin\PostImageController::class, 'store'])
        ->name('posts.images.store');
    Route::delete('/posts/images/{image}', [\App\Http\Controllers\Admin\PostImageController::class, 'destroy'])
        ->where('image', '[A-Za-z0-9][A-Za-z0-9._-]*')
        ->name('posts.images.destroy');
});

Route::middleware(['auth', 'verified', 'safeguarding'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/safeguarding', [\App\Http\Controllers\SafeguardingController::class, 'index'])
        ->name('safeguarding.index');
    // Choose who a concern is about. Declared before the {concern} route so
    // "record" is not swallowed as a concern id.
    Route::get('/safeguarding/record', [\App\Http\Controllers\SafeguardingController::class, 'picker'])
        ->name('safeguarding.picker');
    Route::get('/safeguarding/{concern}', [\App\Http\Controllers\SafeguardingController::class, 'show'])
        ->name('safeguarding.show');
    Route::patch('/safeguarding/{concern}', [\App\Http\Controllers\SafeguardingController::class, 'update'])
        ->name('safeguarding.update');
});

// Coach Routes
Route::middleware(['auth', 'verified', 'coach'])->prefix('coach')->name('coach.')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\CoachController::class, 'dashboard'])->name('dashboard');
    Route::get('/cohort', [\App\Http\Controllers\CoachController::class, 'cohort'])->name('cohort');
    Route::post('/flag/{learner}', [\App\Http\Controllers\CoachController::class, 'flagConcern'])->name('flag');
});

// ── Safeguarding ─────────────────────────────────────────────────────────────
// Raising a concern is open to mentors, coaches and admins alike (the role
// check lives in SafeguardingController), because anyone who notices something
// should be able to escalate it. The concern is recorded in the database and
// the safeguarding lead is notified for review and decision.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/safeguarding/concern/{learner}', [\App\Http\Controllers\SafeguardingController::class, 'create'])
        ->name('safeguarding.create');
    Route::post('/safeguarding/concern/{learner}', [\App\Http\Controllers\SafeguardingController::class, 'store'])
        ->name('safeguarding.store');
});

// Mentor Routes
Route::middleware(['auth', 'verified', 'mentor'])->prefix('mentor')->name('mentor.')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\MentorController::class, 'dashboard'])->name('dashboard');
    Route::get('/learners', [\App\Http\Controllers\MentorController::class, 'learners'])->name('learners');
    Route::post('/log-session', [\App\Http\Controllers\MentorController::class, 'logSession'])->name('log-session');
});

// ── Volunteering ─────────────────────────────────────────────────────────────
// Mentors come through this pipeline too. A mentor is a volunteer role that
// additionally grants the /mentor area above on acceptance, so there is one
// offer-and-onboarding flow rather than two that drift apart.
//
// The claim link is deliberately public and unauthenticated. Volunteers reach
// us through partner organisations and panels as well as the website, so the
// page has to offer registration alongside sign-in. Throttled because the URL
// carries the offer token.
// Public front door. Anyone can put themselves forward against an open role;
// applying grants nothing, it creates a record an admin reads before deciding
// whether to extend an offer. Throttled like the referral form.
Route::get('/volunteer/apply', [VolunteerApplicationController::class, 'create'])->name('volunteer.apply');
Route::post('/volunteer/apply', [VolunteerApplicationController::class, 'store'])
    ->middleware('throttle:5,60')
    ->name('volunteer.apply.store');
Route::get('/volunteer/apply/thanks', [VolunteerApplicationController::class, 'thanks'])->name('volunteer.apply.thanks');

Route::get('/volunteer/offer/{token}', [VolunteerController::class, 'claim'])
    ->middleware('throttle:20,60')
    ->name('volunteer.claim');

// Sets a password and creates the account on the address the offer was sent
// to, so a volunteer never passes through the cohort application. Refuses if
// that address already has an account, which would be takeover by forwarded
// link rather than onboarding.
Route::post('/volunteer/offer/{token}', [VolunteerController::class, 'claimStore'])
    ->middleware('throttle:10,60')
    ->name('volunteer.claim.store');

// Explicit confirmation when the signed-in address is not the one the offer
// went to, rather than binding to whoever happens to be logged in.
Route::post('/volunteer/offer/{token}/continue', [VolunteerController::class, 'claimAs'])
    ->middleware(['auth', 'throttle:10,60'])
    ->name('volunteer.claim.as');

Route::middleware(['auth', 'verified'])->prefix('volunteer')->name('volunteer.')->group(function () {
    Route::get('/', [VolunteerController::class, 'index'])->name('index');
    // Onboarding pack files. They sit on a disk the web server does not serve,
    // so this route is the only way to reach one, and it checks the caller.
    Route::get('/documents/{document}', [VolunteerController::class, 'downloadDocument'])
        ->name('documents.download');
    Route::get('/engagement/{engagement}', [VolunteerController::class, 'show'])->name('show');
    Route::post('/engagement/{engagement}/respond', [VolunteerController::class, 'respond'])->name('respond');
    Route::post('/engagement/{engagement}/hours', [VolunteerController::class, 'storeHours'])->name('hours.store');
});


// Assessment Routes
Route::prefix('assessment')->name('assessment.')->group(function () {
    Route::get('/', [AssessmentController::class, 'index'])->name('index');
    Route::match(['GET', 'POST'], '/start', [AssessmentController::class, 'start'])->name('start');
    Route::get('/question/{question}', [AssessmentController::class, 'question'])->name('question');
    Route::post('/question/{question}/answer', [AssessmentController::class, 'answer'])->name('answer');
    Route::get('/results', [AssessmentController::class, 'results'])->name('results');
    Route::post('/reset', [AssessmentController::class, 'reset'])->name('reset');

    // Identity, captured from the assessment rather than demanded before it.
    // save-progress emails a way back in part way through; contact takes an
    // address at the end so the results can be sent somewhere.
    Route::post('/save-progress', [AssessmentController::class, 'saveProgress'])
        ->middleware('throttle:assessment-contact')
        ->name('save-progress');
    Route::post('/contact', [AssessmentController::class, 'storeContact'])
        ->middleware('throttle:assessment-contact')
        ->name('contact');

    // The token is the credential. Throttled because it is guessable only by
    // brute force, and brute force should not be cheap. Limiters are defined in
    // AppServiceProvider.
    Route::get('/resume/{token}', [AssessmentController::class, 'resume'])
        ->middleware('throttle:assessment-resume')
        ->name('resume');

    // Opting out of the reminder.
    //
    // GET only shows a page with a button; POST is what acts. That split is
    // deliberate: mail scanners and link-preview bots follow URLs in messages,
    // and acting on a GET would opt people out because their employer's
    // security filter looked at the email. RFC 8058 one-click uses POST, which
    // is the same reason.
    Route::get('/unsubscribe/{token}', [AssessmentController::class, 'showUnsubscribe'])
        ->middleware('throttle:assessment-resume')
        ->name('unsubscribe');
    Route::post('/unsubscribe/{token}', [AssessmentController::class, 'unsubscribe'])
        ->middleware('throttle:assessment-resume')
        ->name('unsubscribe.confirm');
});

// ── Partners ──────────────────────────────────────────────────────────────────
Route::get('/partners', [PageController::class, 'partners'])->name('partners');
Route::post('/partners/enquiry', [PageController::class, 'partnerEnquiry'])
    ->middleware('throttle:5,60')
    ->name('partners.enquiry');

// ── AI Labs ───────────────────────────────────────────────────────────────────
Route::get('/ai-labs', [PageController::class, 'aiLabs'])->name('ai-labs');

// ── Mentors ───────────────────────────────────────────────────────────────────
// Public page explaining what mentoring involves and how to volunteer. The
// authenticated /mentor/* routes below are the logged-in mentor's own area and
// are unrelated.
Route::get('/mentors', [PageController::class, 'mentors'])->name('mentors');

// ── Partner referrals ────────────────────────────────────────────────────────
// Public form for partners (community orgs, DWP, church groups etc.) to refer
// someone who could benefit. Consent-gated for the referred person's contact;
// rate-limited to prevent abuse.
Route::get('/refer', [ReferralController::class, 'create'])->name('referral.create');
Route::post('/refer', [ReferralController::class, 'store'])
    ->middleware('throttle:5,60')
    ->name('referral.store');
Route::get('/refer/thanks', [ReferralController::class, 'thanks'])->name('referral.thanks');

// ── IndexNow verification file ───────────────────────────────────────────────
// Serves the key file that Bing / Yandex / Seznam fetch to prove ownership.
// The key lives in .env (INDEXNOW_KEY), never in git. Rotation is a single
// env change plus php artisan config:clear. Route is constrained to hex so
// it cannot shadow real static files.
Route::get('/{key}.txt', function (string $key) {
    $expected = config('services.indexnow.key');
    abort_unless($expected && hash_equals($expected, $key), 404);
    return response($expected, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
})->where('key', '[a-f0-9]{16,128}');

// ── XML sitemap ─────────────────────────────────────────────────────────────
// Generated from the same URL list used by IndexNow so both stay in sync.
// Add or remove pages in config/services.php > indexnow > urls, and both
// this sitemap and the next IndexNow push pick up the change automatically.
Route::get('/sitemap.xml', function () {
    // One list, shared with the IndexNow command. It used to be built here and
    // separately in the command, and the two had drifted: every panel and every
    // course was in the sitemap and in nothing the command ever submitted.
    $dated = \App\Support\SiteUrls::allWithDates();
    $host  = config('services.indexnow.host', 'skillscoop.org');
    // Deploy time for pages that keep no record of their own changes; posts,
    // panels, courses and vacancies carry their real dates, so crawlers
    // recrawl what actually moved instead of everything on every deploy.
    $deploy = date('c', @filemtime(base_path('routes/web.php')) ?: time());

    $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($dated as $path => $modified) {
        $url = 'https://' . $host . '/' . ltrim($path, '/');
        $url = $path === '/' ? 'https://' . $host . '/' : rtrim($url, '/');
        $lastmod = $modified?->toIso8601String() ?: $deploy;
        $xml .= "  <url>\n";
        $xml .= "    <loc>" . htmlspecialchars($url, ENT_XML1) . "</loc>\n";
        $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
        $xml .= "  </url>\n";
    }
    $xml .= '</urlset>' . "\n";

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
});

// ── robots.txt ──────────────────────────────────────────────────────────────
// Points crawlers at the sitemap and hides files that look like pages but
// are not: search-console verification files and the IndexNow key file both
// have HTML/txt extensions and no meta or h1, which trips SEO scanners.
Route::get('/robots.txt', function () {
    $host = config('services.indexnow.host', 'skillscoop.org');

    // Paths excluded from every group. Declared once so the AI crawler group
    // below cannot drift from the wildcard group.
    $private = [
        '# Verification files — required for Search Console but not content.',
        'Disallow: /googlec84eff80aae46a44.html',
        '',
        '# Auth and account pages — not content, do not index.',
        '# /register is deliberately absent: it is the application page, not a',
        '# sign-up form. It carries its own copy about the cohort and is the',
        '# page somebody searching for how to apply should be able to land on.',
        'Disallow: /login',
        'Disallow: /password/',
        'Disallow: /email/',
        'Disallow: /dashboard',
        'Disallow: /admin/',
        'Disallow: /profile',
        '',
        '# Volunteer offer links carry a single-use token, and the',
        '# engagement pages are private. /volunteer/apply stays crawlable.',
        'Disallow: /volunteer/offer/',
        'Disallow: /volunteer/engagement/',
    ];

    $body  = "User-agent: *\n";
    $body .= "Allow: /\n";
    $body .= "\n";
    $body .= implode("\n", $private) . "\n";
    $body .= "\n";

    /*
     * There used to be a second group here naming nineteen AI crawlers and
     * allowing them. It has been removed, because the file it produced
     * contradicted itself.
     *
     * Cloudflare prepends a managed block to this response at the edge, and
     * that block disallows GPTBot, ClaudeBot, CCBot, Google-Extended,
     * Applebot-Extended, Amazonbot, Bytespider and meta-externalagent. Eight of
     * the nineteen we named were therefore told both Disallow: / and Allow: /
     * in the same file. Which one a given crawler honours depends on how it
     * resolves duplicate groups, so the answer was not knowable — worse than
     * either instruction alone, because nobody could reason about it.
     *
     * Removing our group does not block anything that was not already blocked:
     *
     *   - the eight Cloudflare names stay disallowed, now unambiguously;
     *   - the other eleven — OAI-SearchBot, ChatGPT-User, Claude-User,
     *     Claude-SearchBot, PerplexityBot, Perplexity-User, DuckAssistBot and
     *     the rest — have no Cloudflare rule at all, so they fall through to
     *     the wildcard group above and remain allowed. Those are the agents
     *     that fetch a page because somebody asked a question about it, which
     *     is the traffic worth keeping.
     *
     * To allow the training crawlers again, turn the setting off in Cloudflare
     * rather than adding a group back here. Two sources of truth for one file
     * is what caused this.
     */

    $body .= "Sitemap: https://{$host}/sitemap.xml\n";
    return response($body, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
});

// ── llms.txt ────────────────────────────────────────────────────────────────
// The AI-assistant equivalent of sitemap.xml: a plain-text brief a model can
// read in one fetch instead of crawling and guessing. Page list comes from the
// same IndexNow config the sitemap uses; descriptions live in config/agents.php.
Route::get('/llms.txt', function () {
    $org   = config('organisation');
    $host  = config('services.indexnow.host', 'skillscoop.org');
    $base  = 'https://' . $host;
    $pages = config('agents.pages', []);

    $body  = "# {$org['name']}\n\n";
    $body .= "> " . config('agents.summary') . "\n\n";

    foreach (config('agents.facts', []) as $fact) {
        $body .= "- {$fact}\n";
    }
    // Who is behind it, checkable: the register entry, the founder's own
    // site and the independent recognition, each with its source.
    $body .= "\n## Organisation\n\n";
    $body .= "- Legal name: {$org['legal_name']}";
    if (! empty($org['company_number'])) {
        $body .= ", Company No. {$org['company_number']}";
    }
    $body .= "\n";
    if (! empty($org['register_url'])) {
        $body .= "- Companies House record: {$org['register_url']}\n";
    }
    if ($founder = collect($org['people'] ?? [])->firstWhere('founder', true)) {
        $body .= "- Founder: {$founder['name']}, {$founder['job_title']}".(! empty($founder['url']) ? " ({$founder['url']})" : '')."\n";
    }
    foreach ($org['recognition'] ?? [] as $recognition) {
        $body .= "- {$recognition['label']}, {$recognition['event']}".(! empty($recognition['url']) ? " ({$recognition['url']})" : '')."\n";
    }

    // Read from the same records the pages use, so this cannot go stale.
    // Wrapped: llms.txt must still answer if the database is briefly away.
    try {
        $pathways = \App\Models\Pathway::active()->orderByDesc('is_pilot')->orderBy('name')->get();
        $panels   = \App\Models\PanelSession::whereNull('landing_path')->orderByDesc('event_date')->get();
    } catch (\Throwable) {
        $pathways = collect();
        $panels   = collect();
    }

    // Only the founding-cohort tracks take learners. The others have pages
    // but no cohort, and an assistant must not tell someone they can enrol.
    [$open, $notRunning] = $pathways->partition(fn ($p) => $p->is_pilot);

    if ($open->isNotEmpty()) {
        $body .= "\n## Programmes open to the founding cohort\n\nFree to eligible learners.\n\n";
        foreach ($open as $pathway) {
            $body .= "- [{$pathway->name}]({$base}/programs/{$pathway->slug}): ".$pathway->metaDescription()."\n";
        }
    }

    // Said outright, because assistants were sending people who asked how to
    // join the programme to the sessions registration form instead.
    $body .= "\n## How to apply for the founding cohort\n\n";
    $body .= "- Apply here: {$base}/register (create an account; this is the application for the free programme, starting January 2027).\n";
    $body .= "- Not sure which track fits: take the two-minute assessment at {$base}/assessment first.\n";
    $body .= "- Organisations referring someone: {$base}/refer\n";
    $body .= "- The registration form on {$base}/sessions is only for the free online talks. It is not an application for the programme.\n";

    if ($notRunning->isNotEmpty()) {
        $body .= "\n## Further programme areas\n\nDescribed on the site but not currently taking learners.\n\n";
        foreach ($notRunning as $pathway) {
            $body .= "- [{$pathway->name}]({$base}/programs/{$pathway->slug})\n";
        }
    }

    if ($panels->isNotEmpty()) {
        $body .= "\n## The Skills Co-op Sessions\n\nFree online panels on AI, work and inclusion. Past sessions keep their recording on the page.\n\n";
        foreach ($panels as $panel) {
            $when = $panel->event_date ? $panel->event_date->format('j F Y') : 'date to be announced';
            $status = $panel->hasHappened()
                ? ($panel->recording_url ? 'recording available' : 'took place')
                : 'upcoming';
            $body .= "- [{$panel->tagline}]({$base}/sessions/{$panel->slug}): {$when}, {$status}\n";
        }

        $body .= "\nThe sessions are free talks, not the programme. Registering for a session does not apply for the founding cohort.\n";

        if (\App\Models\SessionPrompt::exists()) {
            $body .= "\nThe prompts speakers used in the live builds are collected at {$base}/prompts (free; each session's prompts show after giving a name and email).\n";
        }
    }

    $body .= "\n## Pages\n\n";

    foreach (config('services.indexnow.urls', []) as $path) {
        $page  = $pages[$path] ?? [];
        $title = $page['title'] ?? trim($path, '/') ?: 'Home';
        $url   = $path === '/' ? $base . '/' : $base . '/' . ltrim($path, '/');

        $body .= "- [{$title}]({$url})";
        if (! empty($page['description'])) {
            $body .= ": {$page['description']}";
        }
        $body .= "\n";
    }

    $body .= "\n## Contact\n\n";
    $body .= "- Email: {$org['email']}\n";
    $body .= "- Location: {$org['locality']}, United Kingdom\n";
    foreach ($org['same_as'] ?? [] as $profile) {
        $body .= "- {$profile}\n";
    }

    return response($body, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
});

// ── .well-known/agents.json ─────────────────────────────────────────────────
// Machine-readable card describing the organisation and how an agent reaches
// a human. Served from a route rather than a file because several hosts
// refuse to serve dot-directories out of the public root.
Route::get('/.well-known/agents.json', function () {
    $org  = config('organisation');
    $host = config('services.indexnow.host', 'skillscoop.org');
    $base = 'https://' . $host;

    return response()->json([
        'schema_version' => '1.0',
        'name'           => $org['name'],
        'description'    => config('agents.summary'),
        'url'            => $base,
        'capabilities'   => config('agents.capabilities', []),
        'contact'        => $org['email'],
        'documentation'  => $base . '/llms.txt',
        'endpoints'      => [
            'sitemap'  => $base . '/sitemap.xml',
            'llms_txt' => $base . '/llms.txt',
        ],
        'organization'   => [
            'legal_name' => $org['legal_name'],
            'location'   => $org['locality'] . ', United Kingdom',
            'same_as'    => $org['same_as'] ?? [],
        ],
        'policies'       => [
            'privacy'        => $base . '/privacy',
            'terms'          => $base . '/terms',
            'acceptable_use' => $base . '/acceptable-use',
        ],
    ], 200, [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
});

// ── Legal pages ──────────────────────────────────────────────────────────────
Route::get('/privacy',         [PageController::class, 'privacy'])->name('privacy');
Route::get('/terms',           [PageController::class, 'terms'])->name('terms');
Route::get('/cookies',         [PageController::class, 'cookies'])->name('cookies');
Route::get('/acceptable-use',  [PageController::class, 'acceptableUse'])->name('acceptable-use');

    // LinkedIn OAuth routes
    Route::get('/auth/linkedin', [App\Http\Controllers\LinkedInController::class, 'redirectToProvider'])
        ->name('login.linkedin');
    Route::get('/auth/linkedin/callback', [App\Http\Controllers\LinkedInController::class, 'handleProviderCallback'])
        ->name('login.linkedin.callback');

    // Google OAuth routes
Route::get('/auth/google', [App\Http\Controllers\GoogleController::class, 'redirectToProvider'])
    ->name('login.google');
Route::get('/auth/google/callback', [App\Http\Controllers\GoogleController::class, 'handleProviderCallback'])
    ->name('login.google.callback');

require __DIR__.'/auth.php';
