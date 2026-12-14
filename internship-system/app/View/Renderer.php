<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\View;

final class Renderer
{
    public array $sections = [];

    public array $stacks = [];

    public array $pushed = [];

    public function render(string $name, array $data = []): string
    {
        if (! preg_match('/\\A[a-zA-Z0-9_.-]+\\z/', $name)) {
            throw new \LogicException('Invalid template name.');
        }
        $path = base_path('views/'.str_replace('.', '/', $name).'.php');
        if (! is_file($path)) {
            throw new \LogicException('Missing template '.$name);
        }
        if ($name === 'layouts.workspace') {
            $data['unreadNotificationCount'] = app(\App\Services\Notifications\UserAlertService::class)->unreadCount(auth()->user());
            $data['unreadMessageCount'] = in_array(auth()->user()->role, [\App\Enums\UserRole::Student, \App\Enums\UserRole::Company], true)
                ? app(\App\Services\Internship\ApplicationMessagingService::class)->unreadCount(auth()->user()) : 0;
        }
        $context = new TemplateContext($this);
        $render = function () use ($path, $data, $context) {
            extract($data, EXTR_SKIP);
            $__view = $context;
            $__viewRenderer = $this;
            $errors = new Errors(session('_errors', []));
            ob_start();
            try {
                require $path;

                return [ob_get_clean(), get_defined_vars()];
            } catch (\Throwable $error) {
                ob_end_clean();
                throw $error;
            }
        };
        [$content, $variables] = $render();
        if ($context->parent) {
            return $this->render($context->parent, $variables);
        }

        return $content;
    }

    public function partial(string $name, array $data, array $scope): string
    {
        return $this->render($name, array_replace($scope, $data));
    }

    public function component(string $name, array $attributes, string $slot = ''): string
    {
        return $this->render('components.'.$name, $attributes + ['__component' => new ComponentContext($attributes), 'slot' => new Html($slot)]);
    }
}
