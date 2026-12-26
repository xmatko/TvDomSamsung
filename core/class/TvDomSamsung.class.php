<?php

/*
 * This file is part of Jeedom.
 *
 * Jeedom is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Jeedom is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Jeedom. If not, see <http://www.gnu.org/licenses/>.   
 */

/**
 * ***************************** Includes ******************************
 */
require_once dirname ( __FILE__ ) . '/../../../../core/php/core.inc.php';

include_file ( 'core', 'Logger', 'class', 'TvDomSamsung' );
include_file ( 'core', 'Telecommande/Connectors/TvDomSamsung.TvConnector',  'class', 'TvDomSamsung');
include_file ( 'core', 'Telecommande/TvDomSamsung.CommunicationStatus',     'class', 'TvDomSamsung');


class TvDomSamsung extends eqLogic {
    
    const UPDATE_LOG			= __CLASS__ . '_update';
    const PLUGIN_DEPENDANCE		= '/dependance';
    const OK					= 'ok';
    const NOK					= 'nok';
    const CMD_LINE				= 'smartJHDaemon';
	const PYTHON_PATH			= 'python3';
	const EXEC_PATH				= TvDomSamsung::PYTHON_PATH. '  ' .  __DIR__ . '/../../resources/smartJHDaemon/smartJHDaemon.py';
	const WHICH_PYTHON			= 'which ' . TvDomSamsung::PYTHON_PATH  .  ' | wc -l';
    
/**
	 * ***************************** Attributs ******************************
	 */
	
	/**
	 * *************************** Methode static ***************************
	 */
    
    private static function getPluginDependance()
    {
        return jeedom::getTmpFolder(__CLASS__) . TvDomSamsung::PLUGIN_DEPENDANCE;
    }
    
    public static function dependancy_install()
    {
        Logger::info(__('démarrage installation dépendances', __FILE__));
        Logger::info(__('system type -> ', __FILE__) . system::get('type'));
        
        log::remove(TvDomSamsung::UPDATE_LOG);
        
        return array(
            'script' => dirname(__FILE__) . '/../../resources/install_#stype#.sh ' . jeedom::getTmpFolder('TvDomSamsung') . '/dependance',
            'log'    => log::getPathToLog(TvDomSamsung::UPDATE_LOG)
        );
    }
   
    public static function dependancy_info()
    {
        $return = array();
        $return['log'] = TvDomSamsung::UPDATE_LOG;
        $return['progress_file'] = self::getPluginDependance();
        
        if (exec(TvDomSamsung::WHICH_PYTHON) != 0) {
            $return['state'] = TvDomSamsung::OK;
        } else {
            $return['state'] = TvDomSamsung::NOK;
        }
        return $return;
    }
    
    public static function deamon_info()
    {
        
		Logger::debug('deamon_info()');
        $_infos = array();
        
        //$cmd = "(ps ax || ps w) | grep -ie '" . TvDomSamsung::CMD_LINE . "' | grep -v grep | awk '{print $1}'";
        $ret = exec("(ps ax || ps w) | grep -ie '" . TvDomSamsung::CMD_LINE . "' | grep -v grep | awk '{print $1}'");
        Logger::debug('deamon_info() is running -> "' . $ret);
        if ($ret != 0) {
            $_infos['state'] = TvDomSamsung::OK;
        } else {
            $_infos['state'] = TvDomSamsung::NOK;
			if( config::byKey('samsung_daemon_actif', 'TvDomSamsung')  !== '1') {
				$_infos['state'] = TvDomSamsung::OK;
			}
        }
        
        $_infos['launchable'] = self::check_deamonConfiguration();
        
        Logger::debug('infos deamon_info()' . json_encode($_infos));
        return $_infos;
    }
    
    private static function check_deamonConfiguration()
    {
		Logger::info('check_deamonConfiguration');
		// si demon_actif === false return TvDomSamsung::OK
		if( config::byKey('samsung_daemon_actif', 'TvDomSamsung')  !== '1') {
			config::save('deamonAutoMode', 0, 'TvDomSamsung');
			return TvDomSamsung::OK;
		}
        return (    config::byKey('samsung_daemon_ip', 'TvDomSamsung')  === ''
                 || config::byKey('samsung_daemon_port','TvDomSamsung') === '')
            ? TvDomSamsung::NOK : TvDomSamsung::OK;
        
        //return ( config::byKey('samsung_daemon_actif', 'TvDomSamsung')  === '1') ? TvDomSamsung::OK : TvDomSamsung::NOK;
}

    /****************************************  Gestion du daemon ****************************/
    
    public static function deamon_stop()
    {
        Logger::info(__('stop deamon ', __FILE__) . __CLASS__);
        $_cmd = "(ps ax || ps w) | grep -ie '" . TvDomSamsung::CMD_LINE . "' | grep -v grep | awk '{print $1}' | sudo xargs sudo kill -9 > /dev/null 2>&1";
        exec("(ps ax || ps w) | grep -ie '" . TvDomSamsung::CMD_LINE . "' | grep -v grep | awk '{print $1}' | sudo xargs sudo kill -9 > /dev/null 2>&1");
        //self::deamon_info();
        Logger::debug( __CLASS__ . ' deamon stopped');

    }
    
    public static function deamon_start($_debug = false)
    {
        
        // stop deamon
        self::deamon_stop();
        usleep(500);
        
        $cmd = system::getCmdSudo() . ' ' . TvDomSamsung::EXEC_PATH . ' > /dev/null  2>&1 &' ;
        Logger::info( __('Lancement service  : ', __FILE__) . $cmd);
        exec($cmd);
                            
    }
    
    public static function stopStartDeamon()
    {
        Logger::debug('received stopStartDeamon');
        
        if (self::deamon_info()['state'] == TvDomSamsung::OK) {
            self::deamon_stop();
        } else {
            self::deamon_start();
        }
    }
    
    /****************************************  Gestion du daemon CRON journalier ****************************/
    
   
    /**
	 * ************************* Methode d'instance *************************
	 */
	
	/*
	 * 
	 * fonction appelée pendant la séquence de sauvegarde avant l'insertion
	 * dans la base de données pour une mise à jour d'une entrée
	 * 
	 */
	public function preUpdate() {
		
        // présence délai si modèlek ?
	    if($this->getConfiguration ( 'sub_modele_tv' ) == '1') {
	        $delai_modele_k = $this->getConfiguration('sub_modele_tv_delay');
	        if ($delai_modele_k == '' || ! is_numeric($delai_modele_k)) {
	            throw new Exception(__('délai modèle K non renseigné ou non numérique!', __FILE__));
	        }
	        if ($delai_modele_k < 500 || $delai_modele_k > 1000) {
	            throw new Exception(__('délai modèle K incorrect doit être > 499 et  < 1001', __FILE__));
	        }
	    } else {
	        $this->setConfiguration ( 'sub_modele_tv_delay', 0 );
	    }
	    
	    // présence IP
		$ip_tv = $this->getConfiguration ( 'ip_tv' );
		if ($ip_tv == '') {
			throw new Exception ( 'Adresse IP Tv non renseignée' );
		}
		// Vérifier adresse cohérente
		$matches = array();
		$IPregex = '/^(25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?).(25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?).(25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?).(25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)$/';
		preg_match_all ( $IPregex, $ip_tv, $matches );
		if ($matches [0] [0] != $ip_tv) {
			throw new Exception ( __ ( 'Format adresse IP Tv incorrect !', __FILE__ ) );
		}
		
		// Verifier présence du port TV
		$port_tv = $this->getConfiguration ( 'port_tv' );
		if ($port_tv == '' || ! is_numeric ( $port_tv )) {
			throw new Exception ( __ ( 'Port Tv non renseigné ou non numérique!', __FILE__ ) );
		}
		if ($port_tv < 1 || $port_tv > 65536) {
			throw new Exception ( __ ( 'Port Tv incorrect doit être > 0 et  < 65536', __FILE__ ) );
		}
		
		// si modèle tizen et si WOL, vérifier présence mac adresse
		// vérifier mac adresse si WOL
		$wol_tv = $this->getConfiguration('wol_tv');
		if ($wol_tv == 1) {
		    // check mac adresse
		    $mac_adresse = $this->getConfiguration('adresse_mac_tv');
		    if ($mac_adresse == '') {
		        throw new Exception(__('Adresse mac non renseignée! ', __FILE__));
		    }
		    $macAdresseRegex = '/^([0-9A-Fa-f]{2}[:]){5}([0-9A-Fa-f]{2})$/';
		    preg_match_all($macAdresseRegex, $mac_adresse, $matches);
		    if ($matches[0][0] != $mac_adresse) {
		        throw new Exception(__('Format mac adresse incorrect !', __FILE__));
		    }
		    
		    // si wol broadcast direct -> check ip broadcast direct
		    $wol_tv_broadcast_direct = $this->getConfiguration('wol_tv_direct');
		    //Logger::debug('wol_tv_broadcast : ' . $this->getConfiguration('wol_tv_broadcast'));
		    
		    if($wol_tv_broadcast_direct === '1') {
		        $wol_broadcast_ip_direct = $this->getConfiguration('wol_broadcast_ip_direct', '');
		        if ($wol_broadcast_ip_direct === '') {
		            throw new Exception(__('IP broadcast direct non renseignée ! ', __FILE__));
		        }
		        if (!filter_var($wol_broadcast_ip_direct, FILTER_VALIDATE_IP)){
		            throw new Exception(__('IP broadcast direct incorrect !', __FILE__));
		        }
		    }
		    
		    
		    // si wol broadcast -> check subnet
		    $wol_tv_broadcast = $this->getConfiguration('wol_tv_broadcast');
		    //Logger::debug('wol_tv_broadcast : ' . $this->getConfiguration('wol_tv_broadcast'));
		    
		    if($wol_tv_broadcast === '1') {
		        $wol_broadcast_subnet = $this->getConfiguration('wol_broadcast_subnet', '');
		        if ($wol_broadcast_subnet === '') {
		            throw new Exception(__('Subnet masque non renseigné avec broadcast! ', __FILE__));
		        }
		        if (!filter_var($wol_broadcast_subnet, FILTER_VALIDATE_IP)){
		            throw new Exception(__('Subnet masque incorrect !', __FILE__));
		        }
		    }
		    
		    
		} else {
		    $this->setConfiguration('adresse_mac_tv', '');
		}
		// vérifier présence du code appli
		$app_tv = $this->getConfiguration ( 'app_tv' );
		if ($app_tv == '') {
			throw new Exception ( __ ( 'Application Tv non renseignée, exemple', __FILE__ ) . ' \'jeedom.telecommande.samsung\'' );
		}
		
		// vérifier couleur label
		$couleur_label_tv = $this->getConfiguration ( 'couleur_label_tv' );
		if ($couleur_label_tv == '') {
			throw new Exception ( __ ( 'Couleur label non renseignée', __FILE__ ) . ', exemple de couleur : white | red .. | #ff1524 ...' );
		}
		
		// Vérifier latence 
		$_latence = $this->getConfiguration ( 'scenario_tps_pause' );
		if($_latence === ''){
		    throw new Exception ( __ ( 'Temps de latence non renseigné', __FILE__ ) );
		}
		if(!is_numeric($_latence)){
		    throw new Exception ( __ ( 'Temps de latence non numérique', __FILE__ ) );
		}
		if ($_latence < 0 || $_latence > 2000) {
		    throw new Exception(__('Temps de latence incorrect doit être >= 0 et  < 2001', __FILE__));
		}
		
		// Véeridier latence NUM
		$_latence = $this->getConfiguration ( 'scenario_tps_pause_num' );
		
		if($_latence === ''){
		    throw new Exception ( __ ( 'Temps de latence (NUM) non renseigné', __FILE__ ) );
		}
		if(!is_numeric($_latence)){
		    throw new Exception ( __ ( 'Temps de latence (NUM) non numérique', __FILE__ ) );
		}
		if ($_latence <= 0 || $_latence > 2000) {
		    throw new Exception(__('Temps de latence (NUM) incorrect doit être >= 0 et  < 2001', __FILE__));
		}
		
		/*
		 * vérification OK
		 * 
		 * Si modèle J, demander l'enregegistrement de la Tv par le daemon ...
		 * 
		 */
		Logger::debug('Sub modèle : ' . $this->getConfiguration('sub_modele_tv'));
		
		if($this->getConfiguration('sub_modele_tv') === '2') {  // Tizen Smart Tv modèle J
            //
            //  vérification daemon est lancé !
            // 
            Logger::debug('preUpdate modèle J, status daemon : ' . self::deamon_info()['state']);
            if( self::deamon_info()['state'] === TvDomSamsung::NOK) {
                Logger::error('preUpdate modèle J, erreur , daemon est arrêté : ');
                throw new Exception ( __ ( 'Le daemon n\'est pas démarré, les paramètres ne sont pas sauvegardés.', __FILE__ ));
            }
            
            $communicationStatus = ConnectorImpl_Tizen_Modeles_J::setTv($ip_tv, $port_tv);
            Logger::debug('preUpdate modèle J', $communicationStatus->toString());
            $_result = Utils::o2a($communicationStatus);
            if ($_result['commande_message']['status'] !== 'OK') {
                throw new Exception ( __ ( 'Erreur ' . $_result['commande_message']['message'] , __FILE__ ));
            }
		}
	}
	
	public function toHtml($_version = 'dashboard')	{
			
			$_version = jeedom::versionAlias($_version);
			$_replace = array();
			
			try {
			    	
			    /* ne pas toucher */
			    $_replace['#data-version#']				= $_version;
			    /* fin ne pas toucher */
			    	
			    $_replace['#data-eqlogic_id#']		= $this->getId();
			    $_replace['#eqLogic_name#']			= $this->getName();
			    $_replace['#tv_wallpaper#']			= 'plugins/TvDomSamsung/desktop/modal/images/background/' . $this->getConfiguration ( 'fond_ecran' );
			    $_replace['#data-eqlogic_uid#']     = 'eqLogic_' . $this->getId() . '____' . mt_rand() . '____';

			    // dimension affichage télécommande PC ou tablette
			    
			    $_tele_dimension = explode('|', config::byKey('telecommande_largeur_hauteur', 'TvDomSamsung', '450|500'));
			    $_replace['#telecommande_largeur#'] = trim($_tele_dimension[0]);
			    $_replace['#telecommande_hauteur#'] = trim($_tele_dimension[1]);
			    
			    // dimension affichage smartphone
			    $_tele_smartphone_dimension = explode('|', config::byKey('telecommande_smartphone_largeur_hauteur', 'TvDomSamsung', '290|400'));
			    $_replace['#telecommande_smartphone_largeur#'] = trim($_tele_smartphone_dimension[0]);
			    $_replace['#telecommande_smartphone_hauteur#'] = trim($_tele_smartphone_dimension[1]);
			    
			    
			    $_html = template_replace($_replace, getTemplate('core', $_version, 'SamsungTv.tpl','TvDomSamsung'));
			    	
		    } catch(Exception $e)
		    {
		        Logger::log(Logger::ERROR, $e->getCode() . ' ' . $e->getMessage() . ' en ligne ' . $e->getLine());
		    }
		    
		    return $_html;
	}
 
    /**
     * Récupération des paramètres de configuration
     */
    public function getTvParametres()
    {
        return TvParametres::getInstanceFromConfig($this);
    }
	
	/* * **********************Getteur Setteur*************************** */
}
class TvDomSamsungCmd extends cmd {
	/**
	 * ***************************** Attributs ******************************
	 */
	/* Ajouter ici toutes vos variables propre à votre classe */
	
	/**
	 * *************************** Methode static ***************************
	 */
	
	/**
	 * ************************* Methode d'instance *************************
	 */
	
	/*
	 * Non obligatoire permet de demander de ne pas supprimer les commandes même si elles ne sont pas dans la nouvelle configuration de l'équipement envoyé en JS
	 * public function dontRemoveCmd() {
	 * return true;
	 * }
	 */
	
	/**
	 * Fonction appelée par scenario ou par la commande de test
	 */
	public function execute($_options = array()) {
		if ($this->type == 'action') {
			
			Logger::debug ('Exec commande ', $this->getName () );
			/* @var $this eqLogic */
			switch ($this->getLogicalId ()) {
				case 'activer' :
					Logger::info( __ ( 'commande non utilisee', __FILE__ ), $this->getName () . '/' . $this->getLogicalId () );
					break;

				case 'auth' :
				    Logger::info( __ ( "commande d'authentification", __FILE__ ), $this->getName () . '/' . $this->getLogicalId () );
				    $communicationStatus = TvConnector::authenticateByTv($this->getTvParametres ());
				    if ($communicationStatus->getStatus () != 0) {
				        Logger::error (  __ ( 'Erreur authenticate()', __FILE__ ) . ' ' . $communicationStatus->toString (), '' );
				        throw new Exception ( __ ( 'Erreur Tv Auth()', __FILE__ ) . ' ' . $communicationStatus->toString () );
				    }
				    return $communicationStatus;
				    break;
					    	
// 				case 'eteindre' :
// 					$this->sendKey ( 'KEY_POWEROFF' );
// 					break;
				
				case 'mute' :
					$this->sendKey ( 'KEY_MUTE' );
					break;
				
				case 'on' :
				    // KEY_POWER is a toggle: do nothing if the TV is already on
				    if ($this->getPowerState() === 'on') break;
				    $this->sendKey ( 'KEY_POWER' );
				    break;

				case 'on_off' :
				    $this->sendKey ( 'KEY_POWER' );
				    break;
				
				case 'off' :
				    // KEY_POWER is a toggle: do nothing if the TV says it is not on
				    $_state = $this->getPowerState();
				    if ($_state !== null && $_state !== 'on') break;
				    // disable WOL and send KEY_POWER !!!
				    $tvParameters = $this->getTvParametres();
				    $tvParameters->setWolOff();
				    $_key_power_off = $tvParameters->isLegacyTv() ? 'KEY_POWEROFF' : 'KEY_POWER';
				    $this->sendKey ( $_key_power_off, $tvParameters );
				    break;
				    
				case 'zap' :
				    $this->zapTo ( $_options );
					break;
					
				case 'sendkey' :  // série de commandes, fonction utilisée depuis scénario ou ajax
				    Logger::debug (  __ ( 'eqLogic.cmd -> Commande sendkey touche(s):', __FILE__ ), $_options['slider'] ?? '' );
				    if(isset($_options['slider'])) {
				        $this->sendCmdsAsString($_options['slider']);
				    } else {
				        Logger::error (  __ ( 'Fonction sendkey sans paramètre ?', __FILE__ ));
				       }
				    break;
					    	
				default :
					Logger::error (  __ ( 'Commande inconnue', __FILE__ ), $this->getName () . '/' . $this->getLogicalId () );
					break;
			}
		}
	}
	
	/**
	 * 
	 * 
	 * Récupération des paramètres de configuration
	 * 
	 * 
	 */
	private function getTvParametres() {
	    return $this->getEqLogic()->getTvParametres();
	}
	
	/**
	 * PowerState reported by a Tizen TV ('on', 'standby'), null if unknown
	 */
	private function getPowerState()
	{
	    $_tv = $this->getTvParametres();
	    if ($_tv->isLegacyTv()) return null;

	    $_url = ($_tv->isSSLEncoded() ? 'https' : 'http') . '://' . $_tv->getRemoteIP() . ':' . $_tv->getRemotePort() . '/api/v2/';
	    $_ctx = stream_context_create(array('http' => array('timeout' => 3), 'ssl' => array('verify_peer' => false, 'verify_peer_name' => false)));
	    $_info = json_decode((string) @file_get_contents($_url, false, $_ctx), true);
	    $_state = $_info['device']['PowerState'] ?? null;
	    Logger::debug('PowerState ->', (string) $_state);
	    return $_state;
	}

	private function checkKeyString($_str)
	{
	    if($_str === '') {
	        Logger::error ( __ ( 'Fonction sendkey sans paramètre ?', __FILE__ ));
	        return false;
	    }
	     
	    $_keys = explode ('|', strtoupper($_str));
	     
	    foreach($_keys as $_key)
	    {
	        $_key = trim($_key);
	        if(strpos($_key, 'KEY_')!== 0) {
	            Logger::error (  $_key . __ ( ' invalide ! doit commencer par KEY_', __FILE__ ));
	            return false;
	        }
	    }
	    return true;
	}
	
	private function sendCmdsAsString($_str) // KEy_x | KEY_2 .. KEY_MUTE série d ecommandes avec pipes
	{
	    $_str = trim($_str);
	    
	    if($this->checkKeyString($_str) === false)
	    {
	        return;
	    }
    
	    $_count                = 0;
	    
	    $_interval_pause     = (int) ((float) $this->getEqLogic()->getConfiguration ( 'scenario_tps_pause' ) * 1000);
	    $_interval_pause_num = (int) ((float) $this->getEqLogic()->getConfiguration ( 'scenario_tps_pause_num' ) * 1000);
	    $_keys                 = explode ('|', strtoupper($_str));
	    
	    Logger::debug ( 'sendCmdsAsString  -> ', $_str  . ' latence ms ' . $_interval_pause . ' latence (num) ms ' . $_interval_pause_num);
	    foreach($_keys as $_key)
	    {
	        $_key = trim($_key);
	        $_key_value = str_replace('KEY_', '', $_key);
	        
	        $this->sendKey ( $_key );
	        // last iteration ? ==> ignorer le temps de latence
	        if ($_count++ == sizeof($_keys)) break;

	        $_time_pause = $_interval_pause_num; // attendre une seconde avant d'envoyer le caractère suivant
	        if (!is_numeric ( $_key_value )&& $_key != 'KEY_ENTER') {
	            $_time_pause = $_interval_pause; // attendre une seconde avant d'envoyer le caractère suivant
	        }
 	        usleep($_time_pause); // sleep 0.5 seconde entre touches numériques
	    }
	}
	
	/**
	 * 
	 * 
	 * Envoi commande à télécommande TV fonction générique
	 * 
	 * 
	 */
	private function sendKey($tv_key, $tvParameters = null) {
	    
		Logger::debug ('eqLogic.cmd -> fn sendKey ( 1 touche) -> ', $tv_key );
		// set tv parameters ...
		if ($tvParameters === null) {
		    $tvParameters = $this->getTvParametres ();
		}
		
		$communicationStatus = TvConnector::sendToTv($tvParameters, $tv_key );
		Logger::debug ('sendToTv.$communicationStatus:', $communicationStatus->toString());
		// erreur de transport
		if ($communicationStatus->getStatus () != 0) {
			Logger::error (  __ ( 'Erreur Tv sendkey()', __FILE__ ) . ' ' . $communicationStatus->toString (), '' );
			throw new Exception ( __ ( 'Erreur Tv sendKey()', __FILE__ ) . ' ' . $communicationStatus->toString () );
		}
		if ($communicationStatus->getCommande_Type() == 'daemon_cmd') {
		    // 
		    $_comm_status = json_decode($communicationStatus->getCommande_Message(), true);
		    if($_comm_status['status'] == 'KO') {
		        Logger::error (  __ ( 'Erreur Tv sendkey()', __FILE__ ) . ' ' . $_comm_status['message'], '' );
		        throw new Exception ( __ ( 'Erreur [service] Tv sendKey()', __FILE__ ) . ' ' . $_comm_status['message'] );
		    }
		}
	}
	
	/**
	 *
	 *
	 * Envoi d'une commande de changement de chaine ( 1 ou 2 digits # 0 < 99
	 *
	 * @param  $chaine
	 * 
	 *         	
	 *
	 */
	
	private function zapTo($_options) {
	    
	    Logger::debug ( 'Zap TV  options ->', json_encode($_options) );
	     
	    
	    $_chaine = $this->checkChaine($_options);
	    if ($_chaine === false) return;
	    
		Logger::info ( 'Zap TV  ', $_chaine );
		// composée de plusieurs chiffres envoi de plusieurs commandes ...
		$_digits = str_split ( $_chaine );
		$_str = '';
		foreach($_digits as $_digit) {
		    if(strlen($_str) != 0)  {
		        $_str .= ' | ';
		    }
		    $_str .= 'KEY_' . $_digit;
		}
		$_str .= ' | KEY_ENTER';
		Logger::debug ( 'Zap TV  sequence touches ->',  $_chaine . ' <=> ' . $_str);
		$this->sendCmdsAsString($_str);
	}
	
	/**
	 * *
	 *
	 *
	 * Validation de la commande de changement de chaine
	 * 
	 * 
	 */
	private function checkChaine($_options) {
		if (!isset($_options['slider'] )) {
			Logger::error (  __ ( 'Le n° de chaine n\'est pas saisi!', __FILE__ ), $this->getName () );
			return false;
		}
		
		$chaine = $_options ['slider'];
		if (! is_numeric ( $chaine )) {
			Logger::error ( __ ( 'Le n° de chaine fourni n\'est pas un nombre!', __FILE__ ), $this->getName () );
			return false;
		}
		
		return $chaine;
	}

/**
 * *************************** Getteur/Setteur **************************
 */
}
?>
