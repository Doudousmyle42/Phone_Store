<?php
declare(strict_types=1);

namespace App\Services;

/** Erreur métier de commande : le message est affichable tel quel au client ou à l'admin. */
final class OrderException extends \RuntimeException
{
}
