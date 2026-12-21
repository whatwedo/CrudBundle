<?php
/*
 * Copyright (c) 2017, whatwedo GmbH
 * All rights reserved
 *
 * Redistribution and use in source and binary forms, with or without
 * modification, are permitted provided that the following conditions are met:
 *
 * 1. Redistributions of source code must retain the above copyright notice,
 *    this list of conditions and the following disclaimer.
 *
 * 2. Redistributions in binary form must reproduce the above copyright notice,
 *    this list of conditions and the following disclaimer in the documentation
 *    and/or other materials provided with the distribution.
 *
 * THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS "AS IS"
 * AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT LIMITED TO, THE IMPLIED
 * WARRANTIES OF MERCHANTABILITY AND FITNESS FOR A PARTICULAR PURPOSE ARE DISCLAIMED.
 * IN NO EVENT SHALL THE COPYRIGHT HOLDER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT,
 * INDIRECT, INCIDENTAL, SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING, BUT
 * NOT LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE, DATA, OR
 * PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY THEORY OF LIABILITY,
 * WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT (INCLUDING NEGLIGENCE OR OTHERWISE)
 * ARISING IN ANY WAY OUT OF THE USE OF THIS SOFTWARE, EVEN IF ADVISED OF THE
 * POSSIBILITY OF SUCH DAMAGE.
 */


namespace whatwedo\CrudBundle\Normalizer;

use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use whatwedo\CrudBundle\Definition\DefinitionInterface;

/**
 * Normalizes entities for the CSV export, using the export attributes and
 * callbacks of the definition.
 *
 * Symfony's ObjectNormalizer is final since Symfony 7, so this class
 * implements the normalizer interface itself instead of extending it.
 */
class ObjectNormalizer implements NormalizerInterface, NormalizerAwareInterface
{
    use NormalizerAwareTrait;

    private DefinitionInterface $definition;

    private PropertyAccessorInterface $propertyAccessor;

    private array $customCallbacks = [];

    public function __construct(DefinitionInterface $definition, ?PropertyAccessorInterface $propertyAccessor = null)
    {
        $this->definition = $definition;
        $this->propertyAccessor = $propertyAccessor ?? PropertyAccess::createPropertyAccessor();
    }

    /**
     * @return array
     */
    public function getCustomCallbacks()
    {
        return $this->customCallbacks;
    }

    /**
     * @param array $customCallbacks
     *
     * @return self
     */
    public function setCustomCallbacks($customCallbacks)
    {
        $this->customCallbacks = $customCallbacks;

        return $this;
    }

    public function normalize(mixed $data, ?string $format = null, array $context = []): array
    {
        $normalized = [];
        foreach ($this->definition->getExportAttributes() as $attribute) {
            $value = $this->getAttributeValue($data, $attribute);

            if (null !== $value && !\is_scalar($value)) {
                $value = $this->normalizer->normalize($value, $format, $context);
            }

            $normalized[$attribute] = $value;
        }

        return $normalized;
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return \is_object($data) && !$data instanceof \Traversable;
    }

    public function getSupportedTypes(?string $format): array
    {
        return ['object' => true];
    }

    /**
     * Gets the attribute value.
     */
    protected function getAttributeValue(object $object, string $attribute): mixed
    {
        $attrValue = $this->propertyAccessor->getValue($object, $attribute);
        if (isset($this->customCallbacks[$attribute])) {
            $attrValue = \call_user_func($this->customCallbacks[$attribute], $attrValue, $object);
        }

        return $attrValue;
    }
}
