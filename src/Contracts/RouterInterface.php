<?php

declare(strict_types=1);

namespace CoffeeCode\Router\Contracts;

/**
 * O que controllers, closures e middlewares podem pedir ao roteador
 * (consulta e navegação). Declarar rotas e despachar ficam fora do contrato.
 */
interface RouterInterface
{
    /** URL de uma rota nomeada, ou null se o nome não existir. */
    public function route(string $name, ?array $data = null): ?string;

    /** Dados da requisição (corpo + parâmetros da URL). */
    public function data(): ?array;

    /** Contexto da rota atual (namespace, group, path, route, name, method...). */
    public function current(): ?object;

    /** URL base do projeto. */
    public function home(): string;

    /** Código de erro do último dispatch (404, 501...) ou null. */
    public function error(): ?int;

    /**
     * Redireciona para uma rota nomeada, caminho ou URL e encerra a execução.
     * URLs externas só com $allowExternal = true.
     */
    public function redirect(
        string $route,
        ?array $data = null,
        int $status = 302,
        bool $allowExternal = false
    ): never;
}
