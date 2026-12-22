<?php

namespace App\EventListener;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * The password grant gives a token for a login and a password: nothing stops
 * a program from trying passwords one after the other. The attempts are
 * counted per account and address, and per address (see the rate limiters in
 * config/packages/framework.yaml): beyond the limit, the answer is 429 until
 * the window has passed.
 *
 * The address is the one Symfony reads, which is the address of the proxy
 * unless its network is declared in TRUSTED_PROXIES.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 110)]
class OAuthTokenThrottleListener
{
    public function __construct(
        #[Autowire(service: 'limiter.oauth_password_login')]
        private readonly RateLimiterFactoryInterface $loginLimiter,
        #[Autowire(service: 'limiter.oauth_password_address')]
        private readonly RateLimiterFactoryInterface $addressLimiter,
    ) {}

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !$request->isMethod(Request::METHOD_POST) || '/oauth/v2/token' !== $request->getPathInfo()) {
            return;
        }
        if ('password' !== $request->request->get('grant_type')) {
            return;
        }

        $address = $request->getClientIp() ?? 'unknown';
        $username = mb_strtolower(trim((string) $request->request->get('username', '')));

        $limits = [
            $this->addressLimiter->create($address)->consume(),
            $this->loginLimiter->create(hash('sha256', $address . '|' . $username))->consume(),
        ];
        foreach ($limits as $limit) {
            if (!$limit->isAccepted()) {
                $retryAfter = max(1, $limit->getRetryAfter()->getTimestamp() - time());
                $event->setResponse(new JsonResponse(
                    ['error' => 'too_many_requests', 'error_description' => 'Too many attempts, try again later.'],
                    JsonResponse::HTTP_TOO_MANY_REQUESTS,
                    ['Retry-After' => (string) $retryAfter, 'Cache-Control' => 'no-store', 'Pragma' => 'no-cache']
                ));

                return;
            }
        }
    }
}
