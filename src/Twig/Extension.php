<?php
/*
 * This file is part of the F0ska/AutoGrid package.
 *
 * (c) Victor Shvets
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace F0ska\AutoGridBundle\Twig;

use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Exception\RenderException;
use F0ska\AutoGridBundle\Exception\ViewServiceNotFoundException;
use F0ska\AutoGridBundle\Grid\AutoGrid;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use F0ska\AutoGridBundle\Service\ConfigurationService;
use F0ska\AutoGridBundle\Service\FieldDisplayService;
use F0ska\AutoGridBundle\View\ViewServiceInterface;
use InvalidArgumentException;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Twig\Environment as TwigEnvironment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

use function Symfony\Component\String\u;

final class Extension extends AbstractExtension
{
    public function __construct(
        private readonly TwigEnvironment $twig,
        private readonly ConfigurationService $configurationService,
        #[AutowireLocator('autogrid.view_service', indexAttribute: 'key')]
        private readonly ContainerInterface $viewServices,
        private readonly FieldDisplayService $fieldDisplay,
        private readonly GridUrlGenerator $urlGenerator,
        private readonly GridAccess $access,
        private readonly PropertyAccessorInterface $propertyAccessor
    ) {
    }

    /**
     * @return TwigFunction[]
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('ag_render', $this->agRender(...)),
            new TwigFunction('ag_url', $this->agUrl(...)),
            new TwigFunction('ag_granted', $this->agGranted(...)),
            new TwigFunction('ag_id', $this->agIdentifier(...)),
            new TwigFunction('ag_template', $this->agTemplate(...)),
            new TwigFunction('ag_column_class', $this->agColumnClass(...)),
        ];
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('ag_to_int', $this->agToInt(...)),
            new TwigFilter('ag_truncate', $this->agTruncate(...)),
            new TwigFilter('ag_prepare', $this->agPrepare(...), ['needs_context' => true]),
        ];
    }

    /**
     * @param array{grid: GridContext} $context
     *
     * @return array{template: string, variables: array<string, mixed>}
     */
    public function agPrepare(array $context, FieldDefinition $field, object $entity): array
    {
        $grid = $context['grid'];
        $display = $this->fieldDisplay->get($grid)[$field->name];
        if (!$this->viewServices->has($display['service'])) {
            throw new ViewServiceNotFoundException(sprintf('View service "%s" not found.', $display['service']));
        }
        /** @var ViewServiceInterface $service */
        $service = $this->viewServices->get($display['service']);

        return [
            'template' => $display['template'],
            'variables' => $service->prepare($entity, $field, $grid),
        ];
    }

    public function agRender(AutoGrid $autoGrid): void
    {
        if ($autoGrid->getResponse() !== null) {
            throw new RenderException(sprintf(
                'The grid "%s" has a response, which the controller must return from getResponse() instead of rendering.',
                $autoGrid->getId()
            ));
        }

        echo $this->twig->render($autoGrid->getTemplate(), $autoGrid->getContext());
    }

    /**
     * @param array<string, mixed> $parameters Changes of the present state; null removes a value.
     */
    public function agUrl(GridContext $grid, string $action, array $parameters = []): string
    {
        return $this->urlGenerator->generate($grid, $action, $parameters);
    }

    public function agGranted(GridContext $grid, string $action, ?object $entity = null): bool
    {
        return $this->access->isGranted($grid, $action, $entity);
    }

    /**
     * Returns the identifier of a record for URLs and forms.
     */
    public function agIdentifier(GridContext $grid, object $entity): string
    {
        return (string) $this->propertyAccessor->getValue($entity, $grid->definition->identifier->property);
    }

    public function agToInt(mixed $value): int
    {
        return (int) $value;
    }

    public function agTruncate(mixed $value, int $length): string
    {
        return u(strip_tags((string) $value))
            ->trim()
            ->truncate($length, '…')
            ->toString();
    }

    public function agTemplate(string $templateCode): string
    {
        return $this->configurationService->getTemplate($templateCode);
    }

    public function agColumnClass(FieldDefinition $field, string $area, string $defaultClass = ''): string
    {
        $classes = $field->htmlClasses;
        $columnClass = $classes->column ?? '';

        if ($area === 'column') {
            return trim($columnClass);
        }

        $specificClass = match ($area) {
            'header' => $classes->header ?? '',
            'value' => $classes->value ?? '',
            default => throw new InvalidArgumentException(sprintf('Unknown column class area "%s".', $area)),
        };

        $hasCustomClass = $columnClass !== '' || $specificClass !== '';
        $useDefaultClass = !$classes->override || !$hasCustomClass;

        return trim(implode(' ', array_filter([
            $useDefaultClass ? $defaultClass : '',
            $columnClass,
            $specificClass,
        ])));
    }
}
