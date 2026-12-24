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

namespace F0ska\AutoGridBundle\Metadata;

use F0ska\AutoGridBundle\Definition\EntityDefinition;
use F0ska\AutoGridBundle\Exception\InvalidDefinitionException;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;

/**
 * Checks that the services and form types that a definition names exist.
 *
 * @internal
 */
final class DefinitionChecker
{
    public function __construct(
        #[AutowireLocator('autogrid.filter_condition', indexAttribute: 'key')]
        private readonly ContainerInterface $filterConditions,
        #[AutowireLocator('autogrid.search_service', indexAttribute: 'key')]
        private readonly ContainerInterface $searchServices,
        #[AutowireLocator('autogrid.view_service', indexAttribute: 'key')]
        private readonly ContainerInterface $viewServices
    ) {
    }

    /**
     * @throws InvalidDefinitionException
     */
    public function check(EntityDefinition $definition): void
    {
        $class = $definition->entityClass;
        $search = $definition->search;
        if ($search !== null && !$this->searchServices->has($search->service)) {
            throw new InvalidDefinitionException($class, null, sprintf(
                'search service "%s" is not registered with the tag "autogrid.search_service".',
                $search->service
            ));
        }

        foreach ($definition->formTypes as $action => $formType) {
            $this->checkFormType($class, null, $formType, sprintf('form type "%%s" of the action "%s"', $action));
        }

        foreach ($definition->fields as $field) {
            if ($field->viewService !== null && !$this->viewServices->has($field->viewService)) {
                throw new InvalidDefinitionException($class, $field->name, sprintf(
                    'view service "%s" is not registered with the tag "autogrid.view_service".',
                    $field->viewService
                ));
            }
            if ($field->filter !== null && !$this->filterConditions->has($field->filter->condition)) {
                throw new InvalidDefinitionException($class, $field->name, sprintf(
                    'filter condition "%s" is not registered with the tag "autogrid.filter_condition".',
                    $field->filter->condition
                ));
            }
            $this->checkFormType($class, $field->name, $field->formType, 'form type "%s"');
            $this->checkFormType($class, $field->name, $field->filter?->formType, 'filter form type "%s"');
        }
    }

    private function checkFormType(string $class, ?string $field, ?string $formType, string $description): void
    {
        if ($formType !== null && !class_exists($formType)) {
            throw new InvalidDefinitionException(
                $class,
                $field,
                sprintf($description, $formType) . ' does not exist.'
            );
        }
    }
}
