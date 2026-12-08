<?php

namespace CbHub\Domain;

/** A GitHub release or its cb-hub.json manifest does not match the contract (openapi.yaml). */
final class InvalidRelease extends \RuntimeException
{
}
