<?php

declare(strict_types=1);

namespace SagePilot\Core;

/**
 * Conteneur de services minimal : une fabrique explicite pour les services
 * qui ont besoin de configuration, de l'auto-câblage (par les types des
 * paramètres du constructeur) pour tous les autres. Chaque service est
 * instancié une seule fois, au premier besoin.
 */
final class Container
{
    /** @var array<string, \Closure(self): object> */
    private array $fabriques = [];
    /** @var array<string, object> */
    private array $instances = [];

    /**
     * @template T of object
     * @param class-string<T> $id
     * @param \Closure(self): T $fabrique
     */
    public function definir(string $id, \Closure $fabrique): void
    {
        $this->fabriques[$id] = $fabrique;
    }

    /**
     * @template T of object
     * @param class-string<T> $id
     * @return T
     */
    public function get(string $id): object
    {
        if (!isset($this->instances[$id])) {
            $this->instances[$id] = isset($this->fabriques[$id]) ? ($this->fabriques[$id])($this) : $this->construire($id);
        }
        /** @var T */
        return $this->instances[$id];
    }

    private function construire(string $classe): object
    {
        if (!class_exists($classe)) {
            throw new \LogicException("Service inconnu : {$classe}");
        }
        $reflexion = new \ReflectionClass($classe);
        if (!$reflexion->isInstantiable()) {
            throw new \LogicException("Service non instanciable : {$classe}");
        }
        $arguments = [];
        foreach ($reflexion->getConstructor()?->getParameters() ?? [] as $parametre) {
            $type = $parametre->getType();
            if (!$type instanceof \ReflectionNamedType || $type->isBuiltin()) {
                throw new \LogicException("Paramètre {$classe}::\${$parametre->getName()} : définissez une fabrique.");
            }
            /** @var class-string $nom */
            $nom = $type->getName();
            $arguments[] = $this->get($nom);
        }

        return $reflexion->newInstanceArgs($arguments);
    }
}
