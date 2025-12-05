<?php

namespace App\EventListener;

use Psr\Log\LoggerInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\Routing\RouterInterface;

class OpenCloseListener
{
    public function __construct(
        private readonly RouterInterface $router,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(ControllerEvent $event): void
    {
        $routeName = $event->getRequest()->attributes->get('_route');
        if (!$routeName) {
            return;
        }

        $route = $this->router->getRouteCollection()->get($routeName);
        if (!$route) {
            return;
        }

        $window = $route->getOption('ouverture');
        if (!$window) {
            return;
        }

        $parts = explode('-', (string) $window);
        if (count($parts) !== 2) {
            return;
        }

        [$start, $end] = array_map('intval', $parts);
        $hour = (int) date('G');

        if ($hour >= $start && $hour < $end) {
            return;
        }

        $this->logger->info(sprintf('Acces refuse en dehors de %s', $window));
        $event->setController(fn () => new \Symfony\Component\HttpFoundation\Response('Nous sommes fermes !'));
    }
}
