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

namespace F0ska\AutoGridBundle\Form;

use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Query\AssociatedRecordFinder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\FormInterface;

/**
 * Translates between the fields of a filter form and the filter values of a request.
 *
 * An entity is named by its identifier in a request, whatever choice value the options of the form field give it.
 *
 * @internal
 */
final class FilterValueMapper
{
    public function __construct(private readonly AssociatedRecordFinder $recordFinder)
    {
    }

    /**
     * Reads a submitted form field.
     *
     * @throws InvalidGridParameterException if the submitted value is no choice of the field
     */
    public function read(FormInterface $form): mixed
    {
        if (!$this->selectsEntities($form)) {
            return $form->getViewData();
        }
        // A field with several choices leaves unknown ones out and reports them as errors.
        if (!$form->isSynchronized() || count($form->getErrors()) > 0) {
            throw new InvalidGridParameterException(sprintf(
                'Invalid request parameter: invalid filter value for field "%s"',
                $form->getName()
            ));
        }
        $data = $form->getData();

        return is_iterable($data) ? iterator_to_array($data, false) : $data;
    }

    /**
     * Shows a value of the request in a form field.
     */
    public function write(FormInterface $form, FieldDefinition $field, mixed $value): void
    {
        $identifier = $field->target?->identifier;
        if ($identifier === null || !$this->selectsEntities($form)) {
            $form->submit($value);

            return;
        }

        // The form sets the data of its fields when its own data is read first.
        $form->getParent()?->getData();
        $entities = $this->recordFinder->find($identifier, array_values((array) $value));
        $form->setData($form->getConfig()->getOption('multiple') ? $entities : $entities[0] ?? null);
    }

    private function selectsEntities(FormInterface $form): bool
    {
        for ($type = $form->getConfig()->getType(); $type !== null; $type = $type->getParent()) {
            if ($type->getInnerType() instanceof EntityType) {
                return true;
            }
        }

        return false;
    }
}
