<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Core;

use KaririCode\Contract\Inspection\PropertyChangeApplier;
use KaririCode\Contract\Inspection\PropertyInspector;
use KaririCode\Sanitizer\Attribute\Sanitize;
use KaririCode\Sanitizer\Core\Result\SanitizedObject;

// ── Core: AttributeSanitizer ─────────────────────────────────────────
// Sanitizes an object by the #[Sanitize] attributes on its properties.
// ─────────────────────────────────────────────────────────────────────

/**
 * Cleans a DTO by the rules written on its own properties. It reads the
 * object's #[Sanitize] attributes through a kariricode/contract
 * PropertyInspector, sanitizes the property values with the engine, and
 * writes the changed values to a copy through a PropertyChangeApplier,
 * so readonly DTOs work (kariricode/property-inspector ^4.0
 * implements both). The object passed in is never modified.
 *
 * Preconditions: the inspector decides what an unreadable property means;
 * kariricode/property-inspector's ReflectionPropertyInspector throws for
 * an uninitialized one.
 *
 * Thread-safety: immutable; one AttributeRules per call.
 *
 * Side effects: none beyond the inspector's reads, the applier's copy and
 * the engine's observer.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Contract\Inspection\PropertyAttributeHandler;
 * use KaririCode\Contract\Inspection\PropertyChangeApplier;
 * use KaririCode\Contract\Inspection\PropertyInspector;
 * use KaririCode\Sanitizer\Attribute\Sanitize;
 * use KaririCode\Sanitizer\Core\AttributeSanitizer;
 * use KaririCode\Sanitizer\Core\SanitizerEngine;
 *
 * $signUp = new class {
 *     #[Sanitize('trim', 'lower_case')]
 *     public string $email = ' Ana@Example.com ';
 * };
 *
 * // kariricode/property-inspector ships both ports; these two are the shortest ones that work
 * $inspector = new class implements PropertyInspector {
 *     public function inspect(
 *         object $object,
 *         string $attributeClass,
 *         PropertyAttributeHandler $handler,
 *     ): void {
 *         foreach (new ReflectionObject($object)->getProperties() as $property) {
 *             foreach ($property->getAttributes($attributeClass) as $attribute) {
 *                 $handler->handleAttribute(
 *                     $property->getName(),
 *                     $attribute->newInstance(),
 *                     $property->getValue($object),
 *                 );
 *             }
 *         }
 *     }
 * };
 * $applier = new class implements PropertyChangeApplier {
 *     public function applyChanges(object $object, array $changes): object
 *     {
 *         $copy = clone $object;
 *         foreach ($changes as $property => $value) {
 *             $copy->{$property} = $value;
 *         }
 *
 *         return $copy;
 *     }
 * };
 *
 * $sanitizer = new AttributeSanitizer(new SanitizerEngine(), $inspector, $applier);
 * $clean = $sanitizer->sanitize($signUp)->object;
 *
 * assert($clean->email === 'ana@example.com');
 * assert($signUp->email === ' Ana@Example.com ');
 * ```
 *
 * References: kariricode/property-inspector ADR-006, ADR-008 and ADR-009; ADR-003.
 *
 * @api
 */
final readonly class AttributeSanitizer
{
    public function __construct(
        private SanitizerEngine $engine,
        private PropertyInspector $inspector,
        private PropertyChangeApplier $applier,
    ) {}

    public function sanitize(object $object): SanitizedObject
    {
        $rules = new AttributeRules();
        $this->inspector->inspect(object: $object, attributeClass: Sanitize::class, handler: $rules);
        $values = $rules->values();
        $result = $this->engine->sanitize($values, $rules->fieldRules());
        $changes = [];

        /** @var mixed $original Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($values as $property => $original) {
            /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
            $value = $result->get($property);

            if ($value !== $original) {
                $changes += [$property => $value];
            }
        }

        return new SanitizedObject(object: $changes === [] ? $object : $this->applier->applyChanges($object, $changes), result: $result);
    }
}
