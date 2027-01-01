<?php

namespace ByTIC\Notifications\Notifications;

use ByTIC\Notifications\Messages\Builder\EmailBuilder;
use LogicException;
use ReflectionClass;

/**
 * Trait HasMessageBuilderTrait
 * @package ByTIC\Notifications\Notifications
 */
trait HasMessageBuilderTrait
{

    /**
     * @param string $type
     * @return mixed
     */
    public function generateMessageBuilder($type = 'mail')
    {
        $class = $this->generateMessageBuilderClass($type) ?: $this->generateMessageBuilderClass();
        if ($class === null || !class_exists($class) || (new ReflectionClass($class))->isAbstract()) {
            throw new LogicException(sprintf(
                'The notification "%s" has no builder for its e-mail. Return the class of one from '
                . 'generateMailBuilderClass(), or return channels other than "emailDb" from via().',
                get_class($this)
            ));
        }

        return new $class();
    }

    /**
     * @return string
     */
    public function generateMailBuilderClass()
    {
        return EmailBuilder::class;
    }

    /**
     * @param string $type
     * @return null
     */
    protected function generateMessageBuilderClass($type = 'mail')
    {
        $method = 'generate' . ucfirst($type) . 'BuilderClass';
        if (method_exists($this, $method)) {
            return $this->$method();
        }
        return null;
    }
}
