/* This file is part of Jeedom.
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

/*
 * Fonction pour l'ajout de commande, appellé automatiquement par plugin.template
 */

/* Fonction appelé pour mettre l'affichage du tableau des commandes de votre eqLogic
 * _cmd: les détails de votre commande
 */

/* global jeedom */

$('#modele_tv').change(function() {

	if ($('#modele_tv').val() == '')
		return;
	
	$('#id_sel_sub_modele').empty();
	
	if ($('#modele_tv').val() == 'tizen') {
		$('#app_tv').prop('readonly', false);
		$('#ssl_tv').show();
		$('#wol_tv').show();
		$('#adresse_mac_tv').show();
		$('#id_app_tv_group').show();
		$('#id_sel_sub_modele').append('<option value="0" selected="selected">Standard</option>');
		$('#id_sel_sub_modele').append('<option value="2">Modèle J</option>');
		$('#id_sel_sub_modele').append('<option value="1">Modèle K</option>');
	} else {
		$('#app_tv').prop('readonly', false);
		$('#ssl_tv').hide();
		$('#wol_tv').hide();
		$('#adresse_mac_tv').hide();
		$('#id_app_tv_group').show();
		$('#id_sel_sub_modele').append('<option value="0" selected="selected" >Standard</option>');
		$('#id_sel_sub_modele').append('<option value="ES">Modèle ES</option>');
		$('#id_port_tv').val('55000');
		$('#id_sub_modele_delay').hide();
	}
});

$('#chk_wol_tv').change(function() {
	
//	console.log('#chk_wol_tv changed -> ' 	+ $('#chk_wol_tv').is(':checked'));
//	console.log('#radio_wol_direct -> ' 	+ $('#radio_wol_direct').is(':checked'));
//	console.log('#radio_wol_broadcast -> ' 	+ $('#radio_wol_broadcast').is(':checked'));
	
	if($('#chk_wol_tv').is(':checked')){
		$('#adresse_mac_tv').show();
		$('#radio_wol_direct').show();
		$('#lbl_wol_direct').show();
		$('#radio_wol_broadcast').show();
		$('#lbl_wol_broadcast').show();
		// positionner valeur par défaut
		if( !$('#radio_wol_direct').is(':checked') && !$('#radio_wol_broadcast').is(':checked')) 
		{
			$('#radio_wol_direct').prop('checked', true);
			$('#wol_broadcast_ip_direct').show();
			$('#lbl_broadcast_ip_direct').show();
		}
				
	} else {
		$('#adresse_mac_tv').hide();
		$('#adresse_mac_tv').prop('value','');
		
		$('#radio_wol_direct').hide();
		$('#radio_wol_direct').prop('checked', false);
		$('#lbl_wol_direct').hide();

		$('#wol_broadcast_ip_direct').hide();
		$('#lbl_broadcast_ip_direct').hide();

		
		$('#radio_wol_broadcast').hide();
		$('#radio_wol_broadcast').prop('checked', false);
		$('#lbl_wol_broadcast').hide();
		
		$('#wol_broadcast_subnet').hide();
		$('#lbl_broadcast_subnet').hide();
		$('#wol_broadcast_subnet').prop('value','');	
		
	}
	
//	console.log('apres maj  ');
//	console.log('#radio_wol_direct -> ' + $('#radio_wol_direct').is(':checked'));
//	console.log('#radio_wol_broadcast -> ' + $('#radio_wol_broadcast').is(':checked'));
//	console.log('#wol_broadcast_subnet -> "' + $('#wol_broadcast_subnet').val()) + '"';
//	console.log('apres maj fin  ');
	
});

$('#radio_wol_broadcast').change(function() {
	//console.log('#radio_wol_broadcast change -> ' + $('#radio_wol_broadcast').is(':checked'));
	if($('#radio_wol_broadcast').is(':checked')){
		$('#wol_broadcast_subnet').show();
		$('#lbl_broadcast_subnet').show();
		
		$('#wol_broadcast_ip_direct').hide();
		$('#lbl_broadcast_ip_direct').hide();
		$('#wol_broadcast_ip_direct').prop('value', '');
	}
});

$('#radio_wol_direct').change(function() {
	//console.log('#radio_wol_direct change -> ' + $('#radio_wol_direct').is(':checked'));
	if($('#radio_wol_direct').is(':checked')){
		$('#wol_broadcast_subnet').hide();
		$('#lbl_broadcast_subnet').hide();
		$('#wol_broadcast_subnet').prop('value', '');
		$('#wol_broadcast_ip_direct').show();
		$('#lbl_broadcast_ip_direct').show();

	} 
});


$('#id_sel_sub_modele').change(function(e) {

	//console.log('sub_modele originalEvent ? ' + e.originalEvent);
	if($('#modele_tv').val()  == "tizen") {
		// Modèles J OU k
		if( $("option:selected", this).val() == 0 || $("option:selected", this).val() == 1 )	{
				$('#id_port_tv').prop('readonly', false);
				if($('#id_port_tv').val() != '8001' && $('#id_port_tv').val() != '8002' ) {
					$('#id_port_tv').val('8001');
				}
		}
	
		// Modèles K
		if($("option:selected", this).val() == 1) {
			$('#id_sub_modele_delay').show();
		} else {
			$('#id_sub_modele_delay').hide();
		}	
		
		// Modèles J
		if($("option:selected", this).val() == 2) { // Modèle J
			$('#id_port_tv').val('8080');
			$('#id_port_tv').prop('readonly', true);
		}
	} else {
		// modéles legacy
		$('#id_port_tv').val('55000');
	}
		
});

$('#couleur_label_tv').on('input', function (e) {
	$('.tv_label_couleur').css('color', this.value); 
});


$('#couleur_label_tv').on('input', function (e) {
	$('.tv_label_couleur').css('color', this.value); 
});

$('#sel_background_image').on('change', function (e) {
    var optionSelected = $("option:selected", this);
    var valueSelected = this.value;
    if(valueSelected != '') {
    	$('#id_show_background').attr('src', './plugins/TvDomSamsung/desktop/modal/images/background/' + valueSelected);
    }
});

$('.eqLogicAction[data-action=addLegacy]').off('click').on('click', function () {
    bootbox.prompt("{{Nom de l'équipement Legacy ?}}", function (eqLogic_name) {
        if (eqLogic_name !== null) {
       		SaveConfiguration(eqLogic_name, 'legacy');
       	}
    });
});

$('.eqLogicAction[data-action=addTizen]').off('click').on('click', function () {
    bootbox.prompt("{{Nom de l'équipement Tizen ?}}", function (eqLogic_name) {
        if (eqLogic_name !== null) {
            SaveConfiguration(eqLogic_name, 'tizen');
         }
    });
});


function SaveConfiguration(eqLogic_name, modele_tv)
{
	console.log('js saveConfig');
	
    var tv_configuration = {};
    
    if(modele_tv == 'tizen') {
		ip_tv 	= '192.168.1.11';
		port_tv = 8001;
		app_tv 	= 'jeedom.tizen.app.samsung';
    } else {
		ip_tv 	= '192.168.1.21';
		port_tv = 55000;
		app_tv 	= 'jeedom.telecommande.app.samsung';
    }
    tv_configuration['ip_tv'] 				= '';
    tv_configuration['port_tv'] 			= port_tv;
    tv_configuration['app_tv'] 				= app_tv;
    tv_configuration['modele_tv'] 			= modele_tv;
    tv_configuration['sub_modele_tv'] 		= '0';
    tv_configuration['fond_ecran']			= 'dark.gif';
    tv_configuration['couleur_label_tv']	= 'white';
    tv_configuration['ssl']					= '0';
    tv_configuration['wol_tv']				= '0';
    tv_configuration['adresse_mac_tv']		= '';

    var tv_category = {};
    tv_category['multimedia'] 				= '1';

    var tv_template = {};
    tv_template['dashboard'] 				= 'SamsungTv';
    tv_template['mobile'] 					= 'default';
    
    jeedom.eqLogic.save({
        type: eqType,
        eqLogics: [{name: eqLogic_name, configuration: tv_configuration, category: tv_category, template: tv_template,
        	isEnable: 1,
        	isVisible: 1,
            cmd:[
              	{id: null, name:'Activer' ,logicalId: 'activer', type:'action', subType:'other',  isVisible :'1'}, 
                {id: null, name:'On'      ,logicalId: 'on',      type:'action', subType:'other',  isVisible :'0'}, 
                {id: null, name:'OnOff'   ,logicalId: 'on_off',  type:'action', subType:'other',  isVisible :'0'}, 
                {id: null, name:'Off'  	  ,logicalId: 'off',  	 type:'action', subType:'other',  isVisible :'0'}, 
            	{id: null, name:'Mute'	  ,logicalId: 'mute',    type:'action', subType:'other',  isVisible :'0'},
            	{id: null, name:'Zap'	  ,logicalId: 'zap',     type:'action', subType:'slider', isVisible :'0'},
            	{id: null, name:'SendKey' ,logicalId: 'sendkey', type:'action', subType:'slider', isVisible :'0'},
            	{id: null, name:'Auth' 	  ,logicalId: 'auth', 	 type:'action', subType:'other',  isVisible :'0'}
            	]
    	}],
        error: function (error) {
            $('#div_alert').showAlert({message: error.message, level: 'danger'});
        },
        success: function (_data) {
            var vars = getUrlVars();
            var url = 'index.php?';
            for (var i in vars) {
                if (i != 'id' && i != 'saveSuccessFull' && i != 'removeSuccessFull') {
                    url += i + '=' + vars[i].replace('#', '') + '&';
                }
            }
            modifyWithoutSave = false;
            url += 'id=' + _data.id + '&saveSuccessFull=1';
            loadPage(url);
        }
    });    
}

function addCmdToTable(_cmd) {

	if (!isset(_cmd)) {
		var _cmd = {
			configuration : {}
		};
	}
	if (!isset(_cmd.configuration)) {
		_cmd.configuration = {};
	}
	var tr = '<tr class="cmd" data-cmd_id="' + init(_cmd.id) + '">';

	tr += '<td>';
	tr += '<span class="cmdAttr" data-l1key="id"></span>';
	tr += '</td>';

	tr += '<td>';
	tr += '<input class="cmdAttr form-control input-sm" data-l1key="name" style="width : 140px;" placeholder="{{Nom}}">';
	tr += '</td>';

	tr += '<td>';
	tr += '<input class="cmdAttr form-control type input-sm" data-l1key="type" value="info" disabled style="margin-bottom : 5px;" />';
	// tr += '<span class="subType" subType="' + init(_cmd.subType) +
	// '"></span>';
	tr += '</td>';

	// if (is_numeric(_cmd.id)) {
	tr += '<td>';
	tr += '<a class="btn btn-default btn-xs cmdAction expertModeVisible" data-action="configure"><i class="fa fa-cogs"></i></a> ';
	tr += '<a class="btn btn-default btn-xs cmdAction" data-action="test"><i class="fa fa-rss"></i> {{Tester}}</a>';
	tr += '</td>';

	// }
	tr += '<i class="fa fa-minus-circle pull-right cmdAction cursor" data-action="remove"></i></td>';
	tr += '</tr>';

	// alert(tr);
	$('#table_cmd tbody').append(tr);
	$('#table_cmd tbody tr:last').setValues(_cmd, '.cmdAttr');
	if (isset(_cmd.type)) {
		$('#table_cmd tbody tr:last .cmdAttr[data-l1key=type]').value(
				init(_cmd.type));
	}
	jeedom.cmd.changeType($('#table_cmd tbody tr:last'), init(_cmd.subType));
}
