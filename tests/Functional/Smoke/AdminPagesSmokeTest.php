<?php

namespace App\Tests\Functional\Smoke;

use App\Entity\AnonymousBeneficiary;
use App\Entity\ClosingException;
use App\Entity\Code;
use App\Entity\Commission;
use App\Entity\EmailLog;
use App\Entity\EmailTemplate;
use App\Entity\Event;
use App\Entity\EventKind;
use App\Entity\Formation;
use App\Entity\HelloassoPayment;
use App\Entity\Job;
use App\Entity\Membership;
use App\Entity\MembershipShiftExemption;
use App\Entity\Note;
use App\Entity\OpeningHour;
use App\Entity\OpeningHourKind;
use App\Entity\Period;
use App\Entity\ProcessUpdate;
use App\Entity\Proxy;
use App\Entity\Service;
use App\Entity\Shift;
use App\Entity\ShiftExemption;
use App\Entity\SocialNetwork;
use App\Entity\SwipeCard;
use App\Entity\Task;
use App\Entity\TimeLog;
use App\Entity\User;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\Builder\BeneficiaryBuilder;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Tests\Support\Builder\ShiftBuilder;
use App\Tests\Support\Builder\UniqueSequence;
use App\Tests\Support\Builder\UserBuilder;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use App\Entity\Beneficiary;
use App\Entity\Client;
use App\Entity\DynamicContent;
use Symfony\Component\Routing\Route;

/**
 * Smoke test: visits every GET page of the application as an administrator
 * and fails on anything that does not render (500, Twig or Doctrine
 * exception) or that the administrator should see but is refused (403/404).
 *
 * The unit and controller tests exercise a handful of pages each; a template
 * that breaks only for some data (a form rendered twice, a null where a
 * relation is expected...) goes unnoticed until someone browses to it. This
 * test walks the whole routing table instead, with data rich enough to take
 * the usual branches of the templates (a member with past and upcoming
 * shifts, a fixed shift, several beneficiaries, notes, time logs...).
 *
 * Every GET route is either visited, or listed in EXCLUDED with the reason:
 * testEveryRouteIsVisitedOrExcluded() fails with the routes that are neither,
 * or whose exclusion is stale (the route is gone), so a new page cannot slip
 * through unvisited.
 *
 * @internal
 */
class AdminPagesSmokeTest extends FunctionalTestCase
{
    /**
     * Routes that are not visited, and why. Routes whose name starts with "_"
     * (profiler, toolbar, error pages) and the stateless /api routes are
     * excluded by name or prefix below, not listed here.
     */
    private const EXCLUDED = [
        // Leaves the application or ends the session.
        'fos_user_security_logout' => 'ends the session the test is logged in with',
        'oauth2_authorize' => 'OAuth server endpoint, redirects to the client application',
        'oauth_login' => 'OAuth client flow, redirects to an external identity provider',
        'oauth_logout' => 'OAuth client flow, redirects to an external identity provider',
        'oauth_check' => 'OAuth client callback, needs a code from an external identity provider',
        'liip_imagine_filter' => 'image resizing endpoint, serves binary files from the filesystem',
        'liip_imagine_filter_runtime' => 'image resizing endpoint, serves binary files from the filesystem',
        'helloasso_browser' => 'calls the HelloAsso API',
        'helloasso_campaign_details' => 'calls the HelloAsso API',

        // Anonymous flows: the administrator is redirected away, the page itself needs a token or is for guests.
        'fos_user_registration_register' => 'registration is closed to logged-in users (redirect), tested with the security tests',
        'fos_user_registration_check_email' => 'only after a registration, needs the session of the registration',
        'fos_user_registration_confirm' => 'needs a confirmation token of a pending registration',
        'fos_user_registration_confirmed' => 'only after a registration, needs the session of the registration',
        'fos_user_resetting_request' => 'password reset is for anonymous visitors (redirect when logged in)',
        'fos_user_resetting_check_email' => 'password reset is for anonymous visitors (redirect when logged in)',
        'fos_user_resetting_reset' => 'needs the password reset token of a user',
        'fos_user_security_login' => 'the login form redirects a logged-in user',

        // A GET that changes data or sends mail (the route should be POST: see the follow-up in the report).
        'swipe_in' => 'logs the visitor in as the owner of the badge',
        'code_toggle' => 'GET that opens or closes a code',
        'code_change_done' => 'GET that closes every code',
        'beneficiary_set_main' => 'GET that changes the main beneficiary',
        'pre_user_recall' => 'GET that sends a reminder mail',
        'pre_user_delete' => 'GET that deletes a pre-registration',
        'event_proxy_lite_delete' => 'GET that deletes a proxy',
        'shift_accept_reserved' => 'GET that books a reserved shift',
        'shift_reject_reserved' => 'GET that rejects a reserved shift',
        'helloasso_resolve_orphan' => 'GET that attaches an orphan payment',
        'helloasso_confirm_resolve_orphan' => 'GET that attaches an orphan payment',
        'helloasso_orphan_exit_and_back' => 'GET that logs the visitor out before attaching a payment',
        'user_client_remove' => 'GET that revokes the access of an OAuth client',
    ];

    /**
     * Pages that are refused, by role, because the page is not for that role
     * (and not because the test lacks data): the expected status and why.
     */
    private const REFUSED = [
        'ROLE_ADMIN' => [
            'user_import_csv' => [403, 'ROLE_SUPER_ADMIN only'],
            'admin_event_proxy_edit' => [403, 'ROLE_SUPER_ADMIN only'],
            'client_list' => [403, 'ROLE_SUPER_ADMIN only'],
            'client_edit' => [403, 'ROLE_SUPER_ADMIN only'],
            'commission_new' => [403, 'ROLE_SUPER_ADMIN only'],
            'admin_emails_csv' => [403, 'ROLE_SUPER_ADMIN only'],
            'service_list' => [403, 'ROLE_SUPER_ADMIN only'],
            'service_new' => [403, 'ROLE_SUPER_ADMIN only'],
            'service_edit' => [403, 'ROLE_SUPER_ADMIN only'],
        ],
        // The data belongs to another member: the contact form is for the members of the membership holding the shift.
        'ROLE_SUPER_ADMIN' => [
            'shift_contact_form' => [403, 'not a member of the membership holding the shift'],
        ],
    ];

    /**
     * Pages behind a configuration switch, visited with it on (the default
     * configuration of the tests has it off, and the page is not linked then).
     */
    private const ENVIRONMENT = [
        'ambassador_beneficiary_fixe_without_periodposition_list' => ['USE_FLY_AND_FIXED' => 'true', 'FLY_AND_FIXED_ENTITY_FLYING' => 'Beneficiary'],
    ];

    /** The pages a plain member (no admin role) must be able to open. */
    private const MEMBER_ROUTES = [
        'homepage',
        'about',
        'schedule',
        'booking',
        'event_index',
        'period_index',
        'tasks_list',
        'process_update_list',
        'card_reader_index',
        'fos_user_profile_show',
        'member_show',
        'user_self_register',
    ];

    /** @var array<string, mixed> identifiers of the data created in setUpBeforeClass() */
    private static $data = [];

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        static::loadFixtures(['period']);
        self::createData();

        // The kernel booted to create the data must not outlive it: its connection would hold locks the next class's purge waits for.
        static::ensureKernelShutdown();
    }

    // -------------------------------------------------------
    // Coverage of the routing table
    // -------------------------------------------------------

    public function testEveryRouteIsVisitedOrExcluded(): void
    {
        static::bootKernel();
        $routes = static::getContainer()->get('router')->getRouteCollection();

        $unknown = [];
        foreach (self::visitableRoutes() as $name => $route) {
            $missing = array_diff($route->compile()->getVariables(), array_keys(self::parameters($name) ?? []));
            if ($missing) {
                $unknown[] = sprintf('%s (%s): no value for {%s}', $name, $route->getPath(), implode('}, {', $missing));
            }
        }

        $stale = [];
        foreach (self::EXCLUDED as $name => $reason) {
            if (null === $routes->get($name)) {
                $stale[] = $name;
            }
        }

        $this->assertSame([], $unknown, "Routes the smoke test does not know how to visit: give them parameters in parameters(), or exclude them in EXCLUDED with the reason.\n");
        $this->assertSame([], $stale, 'Routes excluded from the smoke test that no longer exist: remove them from EXCLUDED.');
    }

    // -------------------------------------------------------
    // The visits
    // -------------------------------------------------------

    /**
     * @dataProvider routeProvider
     */
    public function testAdminCanOpenPage(string $route): void
    {
        $this->visitAs($route, 'ROLE_ADMIN');
    }

    /**
     * @dataProvider routeProvider
     */
    public function testSuperAdminCanOpenPage(string $route): void
    {
        $this->visitAs($route, 'ROLE_SUPER_ADMIN');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function routeProvider(): array
    {
        $cases = [];
        foreach (array_keys(self::visitableRoutes()) as $name) {
            $cases[$name] = [$name];
        }

        return $cases;
    }

    /**
     * @dataProvider memberRouteProvider
     */
    public function testMemberCanOpenPage(string $route): void
    {
        $this->visitAs($route, 'ROLE_USER');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function memberRouteProvider(): array
    {
        $cases = [];
        foreach (self::MEMBER_ROUTES as $name) {
            $cases[$name] = [$name];
        }

        return $cases;
    }

    /**
     * An administrator whose account has no membership (a user created to
     * administrate, never registered): the pages of the back office and of the
     * account must not depend on one.
     *
     * @dataProvider accountRouteProvider
     */
    public function testAdminWithoutMembershipCanOpenPage(string $route): void
    {
        $this->visitAs($route, 'ROLE_ADMIN', false);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function accountRouteProvider(): array
    {
        $cases = [];
        foreach (['admin', 'homepage', 'fos_user_profile_show', 'fos_user_profile_edit', 'admin_users_list'] as $name) {
            $cases[$name] = [$name];
        }

        return $cases;
    }

    // -------------------------------------------------------
    // Helpers
    // -------------------------------------------------------

    /**
     * @return array<string, Route> the GET routes of the application that are visited
     */
    private static function visitableRoutes(): array
    {
        static::bootKernel();
        $routes = static::getContainer()->get('router')->getRouteCollection();
        static::ensureKernelShutdown();

        $visitable = [];
        foreach ($routes as $name => $route) {
            $methods = $route->getMethods();
            if ($methods && !in_array('GET', $methods, true)) {
                continue; // POST/DELETE only: a form target, not a page
            }
            if (0 === strpos($name, '_') || 0 === strpos($route->getPath(), '/api/') || isset(self::EXCLUDED[$name])) {
                continue;
            }
            $visitable[$name] = $route;
        }

        return $visitable;
    }

    /**
     * Visits the page logged in as a user with the role. The data the pages
     * are built around is Alice's: the administrator is Alice (the owner of
     * the membership, the shifts, the badge...), the super administrator
     * another member, whose access to what is Alice's own is refused (see
     * REFUSED). Without $withMembership the user has no membership at all.
     */
    private function visitAs(string $route, string $role, bool $withMembership = true): void
    {
        $run = function () use ($route, $role, $withMembership) {
            $em = static::entityManager();
            if (!$withMembership) {
                $user = UserBuilder::aUser()->withRoles($role)->build();
            } elseif ('ROLE_SUPER_ADMIN' === $role) {
                $user = static::persist(MembershipBuilder::aMembership()->build())->getMainBeneficiary()->getUser();
                $user->setRoles(['ROLE_SUPER_ADMIN', 'ROLE_ADMIN']);
            } elseif ('ROLE_ADMIN' === $role) {
                $user = $em->find(Membership::class, self::$data['membership'])->getMainBeneficiary()->getUser();
                $user->setRoles(['ROLE_ADMIN']);
            } else {
                $user = $em->find(Membership::class, self::$data['membership_member'])->getMainBeneficiary()->getUser();
            }
            static::persist($user);

            $client = static::createClient();
            static::logIn($client, $user);
            $this->assertPageRenders($route, $client, $role . ($withMembership ? '' : ' without membership'), self::REFUSED[$role][$route][0] ?? null);
        };

        if (isset(self::ENVIRONMENT[$route])) {
            self::withEnv(self::ENVIRONMENT[$route], $run);
        } else {
            $run();
        }
    }

    /**
     * Runs the callable with environment variables set: the application reads
     * its configuration from them each time a kernel boots.
     *
     * @param array<string, string> $variables
     */
    private static function withEnv(array $variables, callable $callable): void
    {
        $previous = [];
        foreach ($variables as $name => $value) {
            $previous[$name] = [$_ENV[$name] ?? null, $_SERVER[$name] ?? null];
            $_ENV[$name] = $_SERVER[$name] = $value;
        }

        try {
            $callable();
        } finally {
            foreach ($previous as $name => [$env, $server]) {
                if (null === $env) {
                    unset($_ENV[$name]);
                } else {
                    $_ENV[$name] = $env;
                }
                if (null === $server) {
                    unset($_SERVER[$name]);
                } else {
                    $_SERVER[$name] = $server;
                }
            }
        }
    }

    private function assertPageRenders(string $route, KernelBrowser $client, string $who, ?int $refused = null): void
    {
        $parameters = self::parameters($route, 'ROLE_USER' === $who ? 'ROLE_USER' : null);
        $this->assertNotNull($parameters, sprintf('No parameters for route "%s".', $route));

        $url = $client->getContainer()->get('router')->generate($route, $parameters);
        $client->request('GET', $url);
        $response = $client->getResponse();

        if (null !== $refused) {
            $this->assertSame($refused, $response->getStatusCode(), sprintf('%s: GET %s should be refused with %d, see REFUSED.', $who, $url, $refused));

            return;
        }

        if ($response->isRedirection()) {
            $location = $response->headers->get('Location');
            $this->assertStringNotContainsString('://', preg_replace('#^https?://(localhost|127\.0\.0\.1)#', '', $location), sprintf('%s: %s redirects outside the application, to %s.', $who, $url, $location));
            $this->assertStringNotContainsString('/login', $location, sprintf('%s: %s redirects to the login form: the session was not accepted.', $who, $url));

            $client->followRedirect();
            $response = $client->getResponse();
            $url .= ' -> ' . $location;
        }

        $this->assertLessThan(
            400,
            $response->getStatusCode(),
            sprintf("%s: GET %s answered %d.\n%s", $who, $url, $response->getStatusCode(), self::describeError($response->getContent()))
        );
    }

    /** The message of the exception behind an error page, as the debug page shows it. */
    private static function describeError(string $content): string
    {
        if (preg_match('#<div class="exception-message[^>]*>(.*?)</div>#s', $content, $matches)) {
            return trim(html_entity_decode(strip_tags($matches[1])));
        }

        return substr(trim(preg_replace('/\s+/', ' ', strip_tags($content))), 0, 600);
    }

    /**
     * The values of the route parameters, null when the route is unknown.
     *
     * @return null|array<string, mixed>
     */
    private static function parameters(string $route, ?string $role = null): ?array
    {
        $d = self::$data;
        $member = $d['membership'] ?? null;
        $number = 'ROLE_USER' === $role ? ($d['plain_member_number'] ?? null) : ($d['member_number'] ?? null);

        // Routes without parameter need none; the others are looked up here.
        $parameters = [
            'ambassador_phone_show' => ['member_number' => $number],
            'member_show' => ['member_number' => $number],
            'member_new_registration' => ['member_number' => $number],
            'member_new_beneficiary' => ['member_number' => $number],
            'member_add_beneficiary' => ['code' => $d['invite_code'] ?? null],

            'admin_event_edit' => ['id' => $d['event'] ?? null],
            'admin_event_proxies_list' => ['id' => $d['event'] ?? null],
            'admin_event_proxy_edit' => ['id' => $d['event'] ?? null, 'proxy' => $d['proxy'] ?? null],
            'admin_event_signatures' => ['id' => $d['event'] ?? null],
            'admin_event_kind_edit' => ['id' => $d['event_kind'] ?? null],
            'admin_membershipshiftexemption_edit' => ['id' => $d['membership_exemption'] ?? null],
            'admin_openinghour_edit' => ['id' => $d['opening_hour'] ?? null],
            'admin_openinghour_kind_edit' => ['id' => $d['opening_hour_kind'] ?? null],
            'admin_period_edit' => ['id' => $d['period'] ?? null],
            'admin_shiftexemption_edit' => ['id' => $d['shift_exemption'] ?? null],
            'beneficiary_edit' => ['id' => $d['beneficiary'] ?? null],
            'bucket_show_for_beneficiary' => ['id' => $d['bucket_free'] ?? null, 'beneficiary' => $d['beneficiary_bookable'] ?? null, 'cycle' => 0],
            'bucket_show' => ['id' => $d['shift_future'] ?? null],
            'booking_by_day' => ['day' => (new \DateTime('tomorrow'))->format('Y-m-d'), 'beneficiary' => $d['beneficiary'] ?? null, 'cycle' => 0],
            'admin_bucket_show' => ['id' => $d['shift_future'] ?? null],
            'bucket_edit' => ['id' => $d['shift_future'] ?? null],
            'client_edit' => ['id' => $d['client'] ?? null],
            'commission_edit' => ['id' => $d['commission'] ?? null],
            'dynamic_content_edit' => ['id' => $d['dynamic_content'] ?? null],
            'admin_email_log_batch' => ['batchId' => $d['email_batch'] ?? null],
            'admin_email_log_show' => ['id' => $d['email_log'] ?? null],
            'email_template_edit' => ['id' => $d['email_template'] ?? null],
            'event_detail' => ['id' => $d['event'] ?? null],
            'event_proxy_give' => ['id' => $d['event'] ?? null],
            'event_proxy_take' => ['id' => $d['event'] ?? null],
            'formation_edit' => ['id' => $d['formation'] ?? null],
            'helloasso_payment_edit' => ['id' => $d['helloasso_payment'] ?? null],
            'job_edit' => ['id' => $d['job'] ?? null],
            'mail_edit_one_beneficiary' => ['id' => $d['beneficiary'] ?? null],
            'mail_bucketshift' => ['id' => $d['shift_future'] ?? null],
            'note_edit' => ['id' => $d['note'] ?? null],
            'process_update_edit' => ['id' => $d['process_update'] ?? null],
            'registration_edit' => ['id' => $d['registration'] ?? null],
            'service_edit' => ['id' => $d['service'] ?? null],
            'shift_book_admin' => ['id' => $d['shift_free'] ?? null],
            'shift_contact_form' => ['id' => $d['shift_future'] ?? null],
            'admin_socialnetwork_edit' => ['id' => $d['social_network'] ?? null],
            'swipe_qr' => ['code' => $d['swipe_code'] ?? null],
            'swipe_br' => ['code' => $d['swipe_code'] ?? null],
            'task_edit' => ['id' => $d['task'] ?? null],
            'timelog_new' => ['id' => $member],
        ];

        if (array_key_exists($route, $parameters)) {
            return in_array(null, $parameters[$route], true) ? null : $parameters[$route];
        }

        // No entry: fine for a route without variable, reported by the coverage test otherwise.
        return [];
    }

    private static function createData(): void
    {
        $em = static::entityManager();
        $admin = static::persist(UserBuilder::aUser()->withRoles('ROLE_ADMIN')->build());

        // A member with a user for each of two beneficiaries, shifts past and upcoming, notes, time logs...
        $main = BeneficiaryBuilder::aBeneficiary()->named('Alice', 'Smoke')->withAddress();
        $other = BeneficiaryBuilder::aBeneficiary()->named('Bob', 'Smoke');
        $membership = static::persist(
            MembershipBuilder::aMembership()
                ->withMainBeneficiary($main)
                ->withBeneficiary($other)
                ->withFirstShiftDate(new \DateTime('-2 months'))
                ->registeredOn(new \DateTime('-1 year'), new \DateTime('today'))
                ->build()
        );
        $beneficiary = $membership->getMainBeneficiary();

        $job = new Job();
        $job->setName('Smoke job');
        $job->setColor('#aabbcc');
        $job->setMinShifterAlert(2);
        $job->setEnabled(true);
        $em->persist($job);

        $holder = static::persist(MembershipBuilder::aMembership()->build())->getMainBeneficiary();

        $shifts = [
            'shift_past_done' => ShiftBuilder::aShift()->forJob($job)->startingAt(new \DateTime('-10 days 09:00'))->bookedBy($beneficiary)->carriedOut()->build(),
            // The case of the member page that broke: a shift in the past, not validated.
            'shift_past_not_done' => ShiftBuilder::aShift()->forJob($job)->startingAt(new \DateTime('-3 days 09:00'))->bookedBy($beneficiary)->build(),
            'shift_future' => ShiftBuilder::aShift()->forJob($job)->startingAt(new \DateTime('+3 days 09:00'))->bookedBy($beneficiary)->build(),
            'shift_fixed' => ShiftBuilder::aShift()->forJob($job)->startingAt(new \DateTime('+5 days 09:00'))->bookedBy($beneficiary)->fixed()->build(),
            'shift_locked' => ShiftBuilder::aShift()->forJob($job)->startingAt(new \DateTime('+6 days 09:00'))->locked()->build(),
            'shift_free' => ShiftBuilder::aShift()->forJob($job)->startingAt(new \DateTime('+4 days 14:00'))->build(),
            // A bucket the member can still book: another member holds a shift of it (new members cannot be the first).
            'bucket_held' => ShiftBuilder::aShift()->forJob($job)->startingAt(new \DateTime('tomorrow 09:00'))->bookedBy($holder)->build(),
            'bucket_free' => ShiftBuilder::aShift()->forJob($job)->startingAt(new \DateTime('tomorrow 09:00'))->build(),
        ];
        foreach ($shifts as $shift) {
            $em->persist($shift);
        }

        $note = new Note();
        $note->setText('Une note');
        $note->setAuthor($admin);
        $note->setSubject($membership);
        $reply = new Note();
        $reply->setText('Une réponse');
        $reply->setAuthor($admin);
        $reply->setSubject($membership);
        $reply->setParent($note);
        $em->persist($note);
        $em->persist($reply);

        $log = new TimeLog();
        $log->setMembership($membership);
        $log->setTime(180);
        $log->setType(TimeLog::TYPE_SHIFT_VALIDATED);
        $log->setShift($shifts['shift_past_done']);
        $log->setDescription('Créneau validé');
        $log->setCreatedBy($admin);
        $em->persist($log);

        $card = new SwipeCard();
        $card->setBeneficiary($beneficiary);
        $card->setNumber(900001);
        $card->setCode(sprintf('42%010d', UniqueSequence::next()));
        $card->setEnable(true);
        $em->persist($card);

        $formation = $em->getRepository(Formation::class)->findOneBy([]) ?? new Formation();
        if (!$formation->getId()) {
            $formation->setName('Smoke formation');
            $formation->setDescription('Formation');
            $em->persist($formation);
        }
        $formation->addBeneficiary($beneficiary);

        $exemption = new ShiftExemption();
        $exemption->setName('Smoke exemption');
        $em->persist($exemption);
        $membershipExemption = new MembershipShiftExemption();
        $membershipExemption->setShiftExemption($exemption);
        $membershipExemption->setMembership($membership);
        $membershipExemption->setDescription('Raison');
        $membershipExemption->setStart(new \DateTime('-1 month'));
        $membershipExemption->setEnd(new \DateTime('+1 month'));
        $membershipExemption->setCreatedBy($admin);
        $em->persist($membershipExemption);

        $event = $em->getRepository(Event::class)->findOneBy([]);
        $proxy = new Proxy();
        $proxy->setEvent($event);
        $proxy->setGiver($membership);
        $proxy->setOwner($em->getRepository(Beneficiary::class)->findOneBy([]));
        $em->persist($proxy);

        $eventKind = new EventKind();
        $eventKind->setName('Smoke kind');
        $em->persist($eventKind);

        $openingHourKind = new OpeningHourKind();
        $openingHourKind->setName('Smoke opening kind');
        $openingHourKind->setEnabled(true);
        $openingHourKind->setCreatedBy($admin);
        $openingHourKind->setUpdatedBy($admin);
        $em->persist($openingHourKind);

        $closing = new ClosingException();
        $closing->setDate(new \DateTime('+10 days'));
        $closing->setReason('Fermeture');
        $closing->setCreatedBy($admin);
        $em->persist($closing);

        $code = new Code();
        $code->setValue('1234');
        $code->setClosed(false);
        $code->setRegistrar($admin);
        $em->persist($code);

        $registration = $membership->getRegistrations()->first();
        $payment = new HelloassoPayment();
        $payment->setPaymentId(UniqueSequence::next() + 700000);
        $payment->setCampaignId(1);
        $payment->setDate(new \DateTime('-1 day'));
        $payment->setAmount(10.0);
        $payment->setEmail('payeur@test.local');
        $payment->setPayerFirstName('Pat');
        $payment->setPayerLastName('Payeur');
        $payment->setStatus('Authorized');
        $em->persist($payment);

        $batch = '11111111-2222-3333-4444-555555555555';
        $mail = new EmailLog();
        $mail->setSource(EmailLog::SOURCE_MANUAL);
        $mail->setFromAddress('from@test.local');
        $mail->setRecipients('to@test.local');
        $mail->setRecipientCount(1);
        $mail->setSubject('Sujet');
        $mail->setBody('<p>Corps</p>');
        $mail->setStatus(EmailLog::STATUS_SENT);
        $mail->setBatchId($batch);
        $mail->setSentBy($admin);
        $em->persist($mail);

        $template = new EmailTemplate();
        $template->setName('smoke_template');
        $template->setDescription('Modèle');
        $template->setContent('Bonjour');
        $template->setCreatedBy($admin);
        $template->setUpdatedBy($admin);
        $em->persist($template);

        $update = new ProcessUpdate();
        $update->setTitle('Mise à jour');
        $update->setDescription('Description');
        $update->setLink('https://example.test/');
        $update->setDate(new \DateTime());
        $update->setAuthor($admin);
        $em->persist($update);

        $social = new SocialNetwork();
        $social->setName('Smoke network');
        $social->setDescription('Réseau');
        $social->setUrl('https://example.test/social');
        $social->setDisplayedFooter(true);
        $em->persist($social);

        $task = new Task();
        $task->setTitle('Smoke task');
        $task->setPriority(1);
        $task->setStatus('todo');
        $task->setClosed(false);
        $task->setRegistrar($admin);
        $task->setDueDate(new \DateTime('+1 week'));
        $task->addOwner($beneficiary);
        $em->persist($task);

        $anonymous = new AnonymousBeneficiary();
        $anonymous->setEmail('pre@test.local');
        $anonymous->setAmount('10');
        $anonymous->setMode('1');
        $anonymous->setRegistrar($admin);
        $em->persist($anonymous);

        $codes = static::getContainer()->get(\App\Helper\SwipeCard::class);

        $em->flush();

        // A plain member, who is not the one the admin pages are built around.
        $plain = static::persist(MembershipBuilder::aMembership()->withMainBeneficiary(BeneficiaryBuilder::aBeneficiary()->named('Carole', 'Plain'))->build());

        self::$data = [
            'membership' => $membership->getId(),
            'member_number' => $membership->getMemberNumber(),
            'membership_member' => $plain->getId(),
            'plain_member_number' => $plain->getMemberNumber(),
            'invite_code' => $codes->vigenereEncode('pre@test.local'),
            'swipe_code' => $codes->vigenereEncode($card->getCode()),
            'beneficiary' => $beneficiary->getId(),
            // Not the member with the exemption: an exempted member cannot book, and the page shows a booking form.
            'beneficiary_bookable' => $plain->getMainBeneficiary()->getId(),
            'shift_future' => $shifts['shift_future']->getId(),
            'shift_free' => $shifts['shift_free']->getId(),
            'bucket_free' => $shifts['bucket_free']->getId(),
            'note' => $note->getId(),
            'swipe_card' => $card->getId(),
            'formation' => $formation->getId(),
            'shift_exemption' => $exemption->getId(),
            'membership_exemption' => $membershipExemption->getId(),
            'event' => $event->getId(),
            'proxy' => $proxy->getId(),
            'event_kind' => $eventKind->getId(),
            'opening_hour_kind' => $openingHourKind->getId(),
            'opening_hour' => self::firstId(OpeningHour::class),
            'period' => self::firstId(Period::class),
            'client' => self::firstId(Client::class),
            'commission' => self::firstId(Commission::class),
            'dynamic_content' => self::firstId(DynamicContent::class),
            'job' => $job->getId(),
            'service' => self::firstId(Service::class),
            'registration' => $registration->getId(),
            'helloasso_payment' => $payment->getId(),
            'email_log' => $mail->getId(),
            'email_batch' => $batch,
            'email_template' => $template->getId(),
            'process_update' => $update->getId(),
            'social_network' => $social->getId(),
            'task' => $task->getId(),
        ];
    }

    /**
     * @param class-string $class
     *
     * @return null|int|string
     */
    private static function firstId(string $class)
    {
        $entity = static::entityManager()->getRepository($class)->findOneBy([]);

        return $entity ? (method_exists($entity, 'getId') ? $entity->getId() : $entity->getIdentifier()) : null;
    }
}
