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

use Doctrine\ORM\EntityManagerInterface;
use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Exception\RenderException;
use F0ska\AutoGridBundle\Grid\AutoGrid;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use F0ska\AutoGridBundle\View\FieldViewFactory;
use F0ska\AutoGridBundle\View\GridView;
use F0ska\AutoGridBundle\View\TemplateResolver;
use F0ska\AutoGridBundle\View\ViewServiceInterface;
use InvalidArgumentException;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Twig\Environment as TwigEnvironment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

use function Symfony\Component\String\u;

/**
 * @internal
 */
final class Extension extends AbstractExtension
{
    public function __construct(
        private readonly TwigEnvironment $twig,
        private readonly TemplateResolver $templates,
        #[AutowireLocator('autogrid.view_service', indexAttribute: 'key')]
        private readonly ContainerInterface $viewServices,
        private readonly FieldViewFactory $fieldViews,
        private readonly GridUrlGenerator $urlGenerator,
        private readonly GridAccess $access,
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    /**
     * @return TwigFunction[]
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('ag_render', $this->agRender(...), ['is_safe' => ['html']]),
            new TwigFunction('ag_url', $this->agUrl(...)),
            new TwigFunction('ag_granted', $this->agGranted(...)),
            new TwigFunction('ag_id', $this->agIdentifier(...)),
            new TwigFunction('ag_template', $this->agTemplate(...), ['needs_context' => true]),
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
     * Prepares the template of a value and its variables: those of the view service and "display", a FieldView.
     *
     * @param array{grid: GridContext, view?: GridView} $context
     *
     * @return array{template: string, variables: array<string, mixed>}
     */
    public function agPrepare(array $context, FieldDefinition $field, object $entity): array
    {
        $grid = $context['grid'];
        $display = $context['view']->fields[$field->name] ?? $this->fieldViews->create($field, $grid);
        /** @var ViewServiceInterface $service */
        $service = $this->viewServices->get($display->viewService);

        return [
            'template' => $display->template,
            'variables' => $service->prepare($entity, $field, $grid) + ['display' => $display],
        ];
    }

    public function agRender(AutoGrid $autoGrid): string
    {
        if ($autoGrid->getResponse() !== null) {
            throw new RenderException(sprintf(
                'The grid "%s" has a response, which the controller must return from getResponse() instead of rendering.',
                $autoGrid->getId()
            ));
        }

        return $this->twig->render($autoGrid->getTemplate(), $autoGrid->getContext());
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
        return $grid->definition->identifier->toString($entity, $this->entityManager);
    }

    public function agToInt(mixed $value): int
    {
        return (int) $value;
    }

    /**
     * @param int $length Greatest length of the text, 0 for the whole text.
     */
    public function agTruncate(mixed $value, int $length): string
    {
        $text = (string) $value;

        return $length === 0 ? $text : u($text)->trim()->truncate($length, '…')->toString();
    }

    /**
     * Returns the template of an area: the one of the entity, otherwise the configured one.
     *
     * A template of the entity extends the one of the theme by its path below "view.theme".
     *
     * @param array{grid?: GridContext} $context
     */
    public function agTemplate(array $context, string $area): string
    {
        return $this->templates->get($area, ($context['grid'] ?? null)?->definition);
    }

    public function agColumnClass(FieldDefinition $field, string $area, string $defaultClass = ''): string
    {
        $classes = $field->htmlClasses;
        $columnClass = $classes->columnClass ?? '';

        if ($area === 'column') {
            return trim($columnClass);
        }

        $specificClass = match ($area) {
            'header' => $classes->headerClass ?? '',
            'value' => $classes->valueClass ?? '',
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
