<?php

namespace App\EventListener;

use App\Entity\HelloassoPayment;
use App\Entity\Registration;
use App\Entity\User;
use App\Event\HelloassoEvent;
use App\Helper\SwipeCard;
use App\Service\MembershipService;
use Doctrine\ORM\EntityManager;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

class HelloassoEventListener
{
    protected $em;
    protected $container;
    protected $mailer;
    protected $member_email;
    private SwipeCard $swipeCardHelper;

    public function __construct(
        EntityManager $entityManager,
        Container $container,
        MailerInterface $mailer,
        SwipeCard $swipeCardHelper,
        private readonly Environment $twig,
        private readonly UrlGeneratorInterface $router,
        private readonly MembershipService $membershipService,
        private readonly EventDispatcherInterface $eventDispatcher
    ) {
        $this->swipeCardHelper = $swipeCardHelper;
        $this->em = $entityManager;
        $this->container = $container;
        $this->mailer = $mailer;
        $this->member_email = $this->container->getParameter('emails.member');
    }

    public function onPaymentAfterSave(HelloassoEvent $event)
    {
        $payment = $event->getPayment();
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => strtolower($payment->getEmail())]);
        if ($user) {
            $this->linkPaymentToUser($user, $payment);
        } else {
            $url = $this->router->generate('helloasso_resolve_orphan', [
                'id' => $payment->getId(),
                'code' => urlencode($this->swipeCardHelper->vigenereEncode($payment->getEmail())),
            ], UrlGeneratorInterface::ABSOLUTE_URL);

            $needInfo = (new Email())
                ->subject('Merci ' . $payment->getPayerFirstName() . ', mais qui es-tu ?')
                ->from(new Address($this->member_email['address'], $this->member_email['from_name']))
                ->to($payment->getEmail())
                ->html(
                    $this->renderView(
                        'emails/helloasso_wrong_email.html.twig',
                        [
                            'firstname' => $payment->getPayerFirstName(),
                            'email' => $payment->getEmail(),
                            'project_name' => $this->container->getParameter('project_name'),
                            'url' => $url,
                        ]
                    )
                )
            ;
            $this->mailer->send($needInfo);
            // throw new \LogicException('user not found');
        }
    }

    public function onOrphanSolve(HelloassoEvent $event)
    {
        $payment = $event->getPayment();
        $user = $event->getUser();
        if ($user) {
            $this->linkPaymentToUser($user, $payment);
        }
    }

    /**
     * Returns a rendered view.
     *
     * @param string $view       The view name
     * @param array  $parameters An array of parameters to pass to the view
     *
     * @return string The rendered view
     *
     * @throws \Exception
     */
    protected function renderView($view, array $parameters = [])
    {
        return $this->twig->render($view, $parameters);
    }

    protected function linkPaymentToUser(User $user, HelloassoPayment $payment)
    {
        $beneficiary = $user->getBeneficiary();
        if ($beneficiary) {
            $membership = $beneficiary->getMembership();
            if (!$this->membershipService->canRegister($membership)) {
                // throw new \LogicException('user cannot register yet');
                $this->eventDispatcher->dispatch(new HelloassoEvent($payment, $user), HelloassoEvent::TOO_EARLY);
            } else {
                $registration = new Registration();
                $registration->setAmount($payment->getAmount());
                $registration->setCreatedAt($payment->getDate()); // created at payment date

                if ($membership->getLastRegistration()) {
                    $expire = clone $this->membershipService->getExpire($membership);
                    if ($expire >= $payment->getDate()) { // not yet expired
                        $expire->modify('+1 day');
                        $registration->setDate($expire);
                    } else {
                        $registration->setDate($payment->getDate());
                    }
                } else { // first registration
                    $registration->setDate($payment->getDate());
                }

                $registration->setHelloassoPayment($payment);
                $registration->setMode(Registration::TYPE_HELLOASSO);
                $registration->setMembership($membership);

                $this->em->persist($registration);
                $payment->setRegistration($registration);
                $membership->addRegistration($registration);

                // if account closed, re-open
                if ($membership->isWithdrawn()) {
                    $membership->setWithdrawn(false);
                }
                $this->em->persist($membership);

                $this->em->flush();

                $this->eventDispatcher->dispatch(new HelloassoEvent($payment, $beneficiary->getUser()), HelloassoEvent::RE_REGISTRATION_SUCCESS);
            }
        } else {
            throw new \LogicException('user without beneficiary');
        }
    }
}
