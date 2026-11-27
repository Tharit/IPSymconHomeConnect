<?php

require_once(__DIR__ . '/../libs/ModuleUtilities.php');
require_once(__DIR__ . '/../libs/HCLDevice.php');

class HomeConnectLocalFreezer extends HCLDevice
{
    use ModuleUtilities;

    const UID_STATUS_DOOR_FREEZER = 4096;
    
    const VALUE_DOOR_FREEZER_CLOSED = 0;
    const VALUE_DOOR_FREEZER_OPEN = 1;

    const EVENTS = [
        [
                "uid" => 12288,
                "name" => "Refrigeration.Common.Event.Door.AlarmFreezer",
                "desc" => "Refrigeration.Common.Event.Door.AlarmFreezer",
                "level" => "alert"
        ],
        [
                "uid" => 12304,
                "name" => "Refrigeration.Common.Event.Freezer.TemperatureAlarm",
                "desc" => "Refrigeration.Common.Event.Freezer.TemperatureAlarm",
                "level" => "alert"
        ],
        [
                "uid" => 12368,
                "name" => "Refrigeration.Common.Event.ApplianceError",
                "desc" => "Refrigeration.Common.Event.ApplianceError",
                "level" => "critical"
        ]
    ];

    public function Create()
    {
        //Never delete this line!
        parent::Create();

        $this->ConnectParent('{C6D2AEB3-6E1F-4B2E-8E69-3A1A00246850}');

        // properties
        $this->RegisterPropertyString('Topic', 'homeconnect/freezer');
        $this->RegisterPropertyInteger('script', '0');

        // profiles
        $this->RegisterProfileBooleanEx('HomeConnectLocalFreezer.Power', 'Power', '', '', [
            [false, 'Off',  '', -1],
            [true, 'On',  '', -1]
        ]);

        $this->RegisterProfileBooleanEx('HomeConnectLocalFreezer.Door', 'Door', '', '', [
            [false, 'Closed',  '', -1],
            [true, 'Open',  '', -1]
        ]);

        // variables
        $this->RegisterVariableInteger("Connected", "Connected", "", 0);
        $this->RegisterVariableBoolean("Power", "Power", "HomeConnectLocalFreezer.Power", 1);
        $this->RegisterVariableBoolean("Door", "Door", "HomeConnectLocalFreezer.Door", 1);
        $this->RegisterVariableString("State", "State", "", 3);
        
        $this->EnableAction("Power");
    
        $this->HCLInit();
    }

    public function ApplyChanges()
    {
        //Never delete this line!
        parent::ApplyChanges();

        $topic = $this->ReadPropertyString('Topic');
        $filter = implode('/', array_slice(explode('/', $topic), 0, -1)) . '/LWT|' . $topic . '/.*';
        $this->SendDebug('Filter', $filter, 0);
        $this->SetReceiveDataFilter('.*(' . $filter . ').*');

        $this->HCLRequestUpdate();
    }

    public function ReceiveData($JSONString)
    {
        $this->SendDebug('JSON', $JSONString, 0);
        if (empty($this->ReadPropertyString('Topic'))) return;

        $data = json_decode($JSONString);

        $Buffer = $data;

        if (fnmatch('*/LWT', $Buffer->Topic)) {
            $this->HCLUpdateConnected($Buffer->Topic, $Buffer->Payload);
        } else {
            $payload = json_decode($Buffer->Payload, true);
            
            // handle events
            $this->HCLHandleEvents(self::EVENTS, $payload);

            $state = $this->HCLUpdateState($payload);

            $powerState = $this->HCLGet($state, self::UID_SETTING_POWERSTATE, self::VALUE_POWERSTATE_STANDBY);
            
            $doorState = $this->HCLGet($state, self::UID_STATUS_DOOR_FREEZER, self::VALUE_DOOR_FREEZER_CLOSED);

            $this->SetValue("Power", $powerState === self::VALUE_POWERSTATE_ON ? true : false);
            $this->SetValue("Door", $doorState === self::VALUE_DOOR_FREEZER_OPEN ? true : false);
            
            if($powerState !== self::VALUE_POWERSTATE_ON) {
                $state = 'Off';
            } else if($doorState === self::VALUE_DOOR_FREEZER_CLOSED) {
                $state = 'Door closed';
            } else if($doorState === self::VALUE_DOOR_FREEZER_OPEN) {
                $state = 'Door open';
            }
            $this->SetValue("State", $state);
        }
    }

    public function RequestAction($Ident, $Value)
    {
    }
}