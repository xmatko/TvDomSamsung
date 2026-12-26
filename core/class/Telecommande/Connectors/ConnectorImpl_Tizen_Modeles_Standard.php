<?php

if (defined('WEB')) {
    require_once __DIR__ . '/../../../../3rdparty/vendor/textalk/autoload.php';
    require_once __DIR__ . '/IConnector.php';
    require_once __DIR__ . '/../TvDomSamsung.TvParametres.class.php';
    
} else {
    require_once __DIR__  . '/../../../../3rdparty/vendor/textalk/autoload.php';
    require_once __DIR__  . '/IConnector.php';
    require_once __DIR__  . '/../TvDomSamsung.TvParametres.class.php';
}

class ConnectorImpl_Tizen_Modeles_Standard implements IConnector
{
    private $tvParametres;

    public function __construct($tvParametres)
    {
        Logger::debug('creation connector modele -> ConnectorImpl_M ', '');
        $this->tvParametres = $tvParametres;
    }

    public function sendKey($_key)
    {

        try {

            Logger::debug('WebSocket cnx to ', $this->tvParametres->getTizenConnexionUrl());
            $client = new WebSocket\Client($this->tvParametres->getTizenConnexionUrl());

            $tizen_data = '{ "method": "ms.remote.control",' . '"params": { "Cmd": "Click", "DataOfCmd": "' . $_key . '", "Option": "false", "TypeOfRemote": "SendRemoteKey"}}';
            Logger::debug('send data to Tv -> ' . $tizen_data);
            
            $client->send($tizen_data);

            $msg = $client->receive();
            Logger::debug('WebSocket receive', $msg);

            return new CommunicationStatus(true, null, 'reception', $msg);
        } catch (WebSocket\ConnectionException $e) {
            Logger::error('WebSocket error', $e->getMessage());
            return new CommunicationStatus(false, null, 'WebSocket error', $e->getMessage());
        }
    }

    public function authenticate()
    {
        Logger::debug('authenticate', 'not implemented for tizen models');
        // Tizen: pairing happens on the first key sent; callers expect a status object
        return new CommunicationStatus(true, null, 'auth', 'not required for tizen models');
    }

    public function getTvModele()
    {
        return 'Tizen';
    }
    
    public function getClassName()
    {
        return 'ConnectorImpl_Tizen_Modeles_Standard';
    }
}

?>