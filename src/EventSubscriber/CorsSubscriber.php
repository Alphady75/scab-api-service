<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class CorsSubscriber implements EventSubscriberInterface
{
    private array $allowedOrigins;
    private array $allowedMethods;
    private array $allowedHeaders;
    private array $exposedHeaders;

    public function __construct(
        string $allowedOrigins = '*',
        string $allowedMethods = 'GET,POST,PUT,PATCH,DELETE,OPTIONS',
        string $allowedHeaders = 'Authorization,Content-Type,Accept,Origin,X-Requested-With',
        string $exposedHeaders = '',
        private readonly bool $allowCredentials = false,
        private readonly int $maxAge = 3600,
    ) {
        $this->allowedOrigins = $this->parseCsv($allowedOrigins);
        $this->allowedMethods = $this->parseCsv($allowedMethods);
        $this->allowedHeaders = $this->parseCsv($allowedHeaders);
        $this->exposedHeaders = $this->parseCsv($exposedHeaders);
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if (!$this->isApiRequest($request) || !$this->isPreflightRequest($request)) {
            return;
        }

        $response = new Response('', Response::HTTP_NO_CONTENT);
        $this->addCorsHeaders($request, $response);

        $event->setResponse($response);
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();

        if (!$this->isApiRequest($request)) {
            return;
        }

        $response = $event->getResponse();

        if ($response->headers->has('Access-Control-Allow-Origin')) {
            return;
        }

        $this->addCorsHeaders($request, $response);
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 2048],
            KernelEvents::RESPONSE => ['onKernelResponse', -2048],
        ];
    }

    private function addCorsHeaders(Request $request, Response $response): void
    {
        $origin = $request->headers->get('Origin');
        $allowedOrigin = $this->resolveAllowedOrigin($origin);

        if ($allowedOrigin === null) {
            return;
        }

        $response->headers->set('Access-Control-Allow-Origin', $allowedOrigin);
        $response->headers->set('Access-Control-Allow-Methods', implode(', ', $this->allowedMethods));
        $response->headers->set('Access-Control-Allow-Headers', $this->resolveAllowedHeaders($request));
        $response->headers->set('Access-Control-Max-Age', (string) $this->maxAge);

        if ($this->allowCredentials) {
            $response->headers->set('Access-Control-Allow-Credentials', 'true');
        }

        if ($this->exposedHeaders !== []) {
            $response->headers->set('Access-Control-Expose-Headers', implode(', ', $this->exposedHeaders));
        }

        $response->setVary(['Origin', 'Access-Control-Request-Method', 'Access-Control-Request-Headers'], false);
    }

    private function resolveAllowedOrigin(?string $origin): ?string
    {
        if ($origin === null || $origin === '') {
            return $this->allowCredentials ? null : '*';
        }

        if (in_array('*', $this->allowedOrigins, true)) {
            return $this->allowCredentials ? $origin : '*';
        }

        return in_array($origin, $this->allowedOrigins, true) ? $origin : null;
    }

    private function resolveAllowedHeaders(Request $request): string
    {
        if (!in_array('*', $this->allowedHeaders, true)) {
            return implode(', ', $this->allowedHeaders);
        }

        return $request->headers->get('Access-Control-Request-Headers', '*');
    }

    private function isApiRequest(Request $request): bool
    {
        return str_starts_with($request->getPathInfo(), '/api/');
    }

    private function isPreflightRequest(Request $request): bool
    {
        return $request->isMethod(Request::METHOD_OPTIONS)
            && $request->headers->has('Origin')
            && $request->headers->has('Access-Control-Request-Method');
    }

    private function parseCsv(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value)), static fn (string $item): bool => $item !== ''));
    }
}
