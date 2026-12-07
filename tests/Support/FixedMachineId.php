<?php

namespace Tests\Support;

use App\Services\License\MachineId;

/** Test double: a machine id that does not touch the hardware. */
class FixedMachineId extends MachineId
{
    private $id;

    public function __construct($id)
    {
        $this->id = $id;
    }

    public function get()
    {
        return $this->id;
    }
}
