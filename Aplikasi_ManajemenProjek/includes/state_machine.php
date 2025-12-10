<?php
class StateMachine {
    private $state;
    private $transitions = [];

    public function __construct($initial) { $this->state = $initial; }

    public function add($from, $event, $to) { $this->transitions[$from][$event] = $to; }

    public function dispatch($event) {
        $from = $this->state;
        if (isset($this->transitions[$from]) && isset($this->transitions[$from][$event])) {
            $this->state = $this->transitions[$from][$event];
        } elseif (isset($this->transitions['*']) && isset($this->transitions['*'][$event])) {
            $this->state = $this->transitions['*'][$event];
        }
        return $this->state;
    }

    public function state() { return $this->state; }
}

