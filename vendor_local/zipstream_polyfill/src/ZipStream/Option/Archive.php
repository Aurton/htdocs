<?php
namespace ZipStream\Option;

/**
 * Мини-параметры для полифилла ZipStream.
 * Реализуем только то, что ожидает PhpSpreadsheet 5.x
 */
class Archive
{
    /** @var resource|null */
    private $outputStream = null;

    /** @var bool */
    private $enableZip64 = true;

    /** @var bool */
    private $flushOutput = false;

    public function __construct(array $options = [])
    {
        if (isset($options['outputStream'])) {
            $this->outputStream = $options['outputStream'];
        }
        if (isset($options['enableZip64'])) {
            $this->enableZip64 = (bool)$options['enableZip64'];
        }
        if (isset($options['flushOutput'])) {
            $this->flushOutput = (bool)$options['flushOutput'];
        }
    }

    /** Совместимость: PhpSpreadsheet вызывает это */
    public function setEnableZip64($flag)
    {
        $this->enableZip64 = (bool)$flag;
        return $this;
    }

    public function getEnableZip64()
    {
        return $this->enableZip64;
    }

    /** Поток вывода, куда ZipStream пишет результат */
    public function setOutputStream($stream)
    {
        $this->outputStream = $stream;
        return $this;
    }

    public function getOutputStream()
    {
        return $this->outputStream;
    }

    public function setFlushOutput($flag)
    {
        $this->flushOutput = (bool)$flag;
        return $this;
    }

    public function getFlushOutput()
    {
        return $this->flushOutput;
    }

    public function __call($name, $args)
    {
        if (strncmp($name, 'set', 3) === 0) {
            return $this; // fluent
        }
        return null;
    }
}