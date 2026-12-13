<?php

namespace PHPExif\Adapter;

use ForceUTF8\Encoding;
use PHPExif\Contracts\AdapterInterface;
use PHPExif\Contracts\HydratorInterface;
use PHPExif\Contracts\MapperInterface;
use PHPExif\Hydrator\Mutator;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * PHP Exif Reader Adapter Abstract
 *
 * Implements common functionality for the reader adapters
 *
 * @category    PHPExif
 * @package     Reader
 */
abstract class AbstractAdapter implements AdapterInterface, LoggerAwareInterface
{
    /** @var class-string<HydratorInterface> $hydratorClass */
    protected string $hydratorClass = Mutator::class;
    protected ?MapperInterface $mapper = null;
    protected ?HydratorInterface $hydrator = null;
    protected ?LoggerInterface $logger = null;
    /** @var class-string<MapperInterface> $mapperClass */
    protected string $mapperClass;

    /**
     * Class constructor
     *
     * @param array $options Optional array of data to initialize the object with
     */
    public function __construct(array $options = [])
    {
        if (count($options) > 0) {
            $this->setOptions($options);
        }
    }

    /**
     * Mutator for the data mapper
     */
    final public function setMapper(MapperInterface $mapper): AdapterInterface
    {
        $this->mapper = $mapper;

        return $this;
    }

    /**
     * Accessor for the data mapper
     */
    public function getMapper(): MapperInterface
    {
        if (null === $this->mapper) {
            // lazy load one
            $mapper = new $this->mapperClass();
            $this->setMapper($mapper);

            return $mapper;
        }

        return $this->mapper;
    }

    /**
     * Mutator for the hydrator
     */
    public function setHydrator(HydratorInterface $hydrator): AdapterInterface
    {
        $this->hydrator = $hydrator;

        return $this;
    }

    /**
     * Accessor for the data hydrator
     */
    public function getHydrator(): HydratorInterface
    {
        if (null === $this->hydrator) {
            // lazy load one
            $hydrator = new $this->hydratorClass();
            $this->setHydrator($hydrator);

            return $hydrator;
        }

        return $this->hydrator;
    }

    /**
     * Mutator for the logger, which receives the errors the adapter recovers from
     */
    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }

    /**
     * Accessor for the logger; a logger that discards everything if none was set
     */
    public function getLogger(): LoggerInterface
    {
        return $this->logger ??= new NullLogger();
    }

    /**
     * Set array of options in the current object
     */
    public function setOptions(array $options): AdapterInterface
    {
        $hydrator = $this->getHydrator();
        $hydrator->hydrate($this, $options);

        return $this;
    }

    /**
     * Encodes an array of strings into UTF8
     *
     * @template T of array|string
     * @param T $data
     * @return (T is string ? string : array)
     */
    // @codeCoverageIgnoreStart
    // this is fine because we use it directly in our tests for Exiftool and Native
    public function convertToUTF8(array|string $data): array|string
    {
        if (is_array($data)) {
            /** @var array|string|null $v */
            foreach ($data as $k => $v) {
                if ($v !== null) {
                    $data[$k] = $this->convertToUTF8($v);
                }
            }
        } else {
            $data = Encoding::toUTF8($data);
        }
        return $data;
    }
    // @codeCoverageIgnoreEnd
}
