
function update_workspace(id) {
	var tr = document.getElementById(id);
	if (tr == null) {
		return;
	}
	(tr.style.display == "none") ? eval('document.frmWorkspace.pd_option_view_'+id+'.value=0') : eval('document.frmWorkspace.pd_option_view_'+id+'.value=1');
	(tr.style.display == "none") ? eval('document.editFrm.pd_option_view_'+id+'.value=0') : eval('document.editFrm.pd_option_view_'+id+'.value=1');
	(tr.style.display == "none") ? eval('document.frm_bulk.pd_option_view_'+id+'.value=0') : eval('document.frm_bulk.pd_option_view_'+id+'.value=1');
}

/**
 * Shows or hides one of the workspace panels (and swaps its +/- icons).
 *
 * @param id     the id of the panel
 * @param option 'expand', 'collapse' or nothing to toggle
 */
function toggle_panel(id, option) {
	var panel = document.getElementById(id);
	if (panel == null) {
		return;
	}
	var show = (option == 'expand') ? true : ((option == 'collapse') ? false : (panel.style.display == 'none'));
	panel.style.display = show ? '' : 'none';
	var img = document.getElementById(id + '_expand');
	if (img != null) {
		img.style.display = show ? 'none' : 'inline';
	}
	img = document.getElementById(id + '_collapse');
	if (img != null) {
		img.style.display = show ? 'inline' : 'none';
	}
}

function expandAll() {
      toggle_panel('project', 'expand');
      toggle_panel('gantt', 'expand');
      toggle_panel('tasks', 'expand');
      toggle_panel('actions', 'expand');
      toggle_panel('addtasks', 'expand');
      toggle_panel('files', 'expand');
      update_workspace('project');
      update_workspace('gantt');
      update_workspace('tasks');
      update_workspace('actions');
      update_workspace('addtasks');
      update_workspace('files');
}

function collapseAll() {
      toggle_panel('project', 'collapse');
      toggle_panel('gantt', 'collapse');
      toggle_panel('tasks', 'collapse');
      toggle_panel('actions', 'collapse');
      toggle_panel('addtasks', 'collapse');
      toggle_panel('files', 'collapse');
      update_workspace('project');
      update_workspace('gantt');
      update_workspace('tasks');
      update_workspace('actions');
      update_workspace('addtasks');
      update_workspace('files');
}
/**
* Get the end of the previous working day 
*/
function prev_working_day( dateObj ) {
	while ( ! isInArray(working_days, dateObj.getDay()) || dateObj.getHours() < cal_day_start ||
	      (	dateObj.getHours() == cal_day_start && dateObj.getMinutes() == 0 ) ){

		dateObj.setDate(dateObj.getDate()-1);
		dateObj.setHours( cal_day_end );
		dateObj.setMinutes( 0 );
	}

	return dateObj;
}
/**
* Get the start of the next working day 
*/
function next_working_day( dateObj ) {
	while ( ! isInArray(working_days, dateObj.getDay()) || dateObj.getHours() >= cal_day_end ) {
		dateObj.setDate(dateObj.getDate()+1);
		dateObj.setHours( cal_day_start );
		dateObj.setMinutes(0);
	}

	return dateObj;
}
	
function addBulkComponent(li) {
	var newitem = document.createElement('input');
	newitem.type = 'hidden';
	newitem.id = 'bulk_selected_task[' + li + ']';
	newitem.name = 'bulk_selected_task[' + li + ']';
	document.getElementById('tbl_bulk').appendChild(newitem);
}

function removeBulkComponent(li) {
    var t = document.getElementById('tbl_bulk');
    var old = document.getElementById('bulk_selected_task['+li+']');
    if (old) {
        t.removeChild(old);
    }
}


function select_all_rows(cmbObj, elements_name) {
    var checked = cmbObj.checked;
    var checkboxes = document.getElementsByName(elements_name);

    // check all
    for (var i = 0; i < checkboxes.length; i++) {
        id = checkboxes[i].value;
        checkboxes[i].checked = checked;

        result = (checked) ? addBulkComponent(id) : removeBulkComponent(id);
    }
}

function addUser(form) {
	var fl = form.bulk_task_user;
	var pc = form.bulk_task_assign_perc;
	var au = form.bulk_task_assign.length -1;
	//gets value of percentage assignment of selected resource
	var perc = pc.options[pc.selectedIndex].value;

	var users = "x";

	//build array of assiged users
	for (au; au > -1; au--) {
		users = users + "," + form.bulk_task_assign.options[au].value + ",";
	}

	//Pull selected resources and add them to list
	if (fl.value > 0 && pc.value > 0) {
		if (fl.options[fl.selectedIndex].selected && users.indexOf( "," + fl.options[fl.selectedIndex].value + "," ) == -1) {
			t = form.bulk_task_assign.length;
			opt = new Option( fl.options[fl.selectedIndex].text+" ["+perc+"%]", fl.options[fl.selectedIndex].value);
			form.bulk_task_hperc_assign.value += fl.options[fl.selectedIndex].value+"="+perc+";";
			form.bulk_task_assign.options[t] = opt;
		}
	}
}

function removeUser(form) {
	var fl = form.bulk_task_assign.length -1;
	var au = form.bulk_task_assign.length -1;

	var users = "x";

	//build array of assiged users
	for (au; au > -1; au--) {
		users = users + "," + form.bulk_task_assign.options[au].value + ",";
	}
	
	for (fl; fl > -1; fl--) {
		if (form.bulk_task_assign.options[fl].selected && users.indexOf( "," + form.bulk_task_assign.options[fl].value + "," ) > -1) {
			var selValue = form.bulk_task_assign.options[fl].value;			
			var re = ".*("+selValue+"=[0-9]*;).*";
			var hiddenValue = form.bulk_task_hperc_assign.value;
			if (hiddenValue) {
				var b = hiddenValue.match(re);
				if (b[1]) {
					hiddenValue = hiddenValue.replace(b[1], '');
				}
				form.bulk_task_hperc_assign.value = hiddenValue;
			      form.bulk_task_assign.options[fl] = null;
			}
		}
	}
}
