<?php

declare(strict_types=1);

return [
    'time' => ', expected around :time',
    'received' => 'We received your appointment request with :doctor at :place for :date. Ref :ref. Your serial number will be sent by SMS once it is confirmed.',
    'confirmed' => 'Your appointment with :doctor at :place on :date is confirmed. Serial No: :serial:time. Ref :ref. Live serial: :track',
    'rescheduled' => 'Your appointment with :doctor at :place has been moved to :date and is confirmed. Serial No: :serial:time. Ref :ref. Live serial: :track',
    'reminder' => 'Reminder: your appointment with :doctor at :place is on :date. Serial No: :serial:time. Ref :ref. Live serial: :track',
    'cancelled' => 'Your appointment with :doctor at :place on :date has been cancelled. Ref :ref. Please book again if needed.',
];
