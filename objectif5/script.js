const radioButtons = document.querySelectorAll('input[name="option"]');
const joinTeamForm = document.getElementById('joinTeamForm');
const newTeamForm = document.getElementById('newTeamForm');

// switch between forms selon radio button selection
radioButtons.forEach(radio => {
    radio.addEventListener('change', function () {
        if (this.value === 'join') {
            joinTeamForm.style.display = 'block';
            newTeamForm.style.display = 'none';
        } else {
            joinTeamForm.style.display = 'none';
            newTeamForm.style.display = 'block';
        }
    });
});

// Handle joining existing team
document.getElementById('joinTeamForm').addEventListener('submit', function (e) {
    e.preventDefault();

    const teamName = document.getElementById('selectTeam').value;
    const memberName = document.getElementById('memberName').value;
    const memberStatus = document.getElementById('memberStatus').value;

    const table = document.querySelector('table');
    const rows = Array.from(table.getElementsByTagName('tr')); // this will get all rows in the table

    let teamStartIndex = -1; // -1 indicates not found
    let teamCell = null; // to hold the team cell reference
    let rowspan = 0; // to hold the current rowspan
    let teamEndIndex = -1; // -1 indicates not found

    // Find where the team starts
    for (let i = 0; i < rows.length; i++) {
        if (rows[i].cells[0] && rows[i].cells[0].textContent.trim() === teamName) {
            teamStartIndex = i;
            teamCell = rows[i].cells[0];
            rowspan = parseInt(teamCell.getAttribute('rowspan')) || 1; // default to 1 if no rowspan pour generaliser le code
            teamEndIndex = i + rowspan - 1;
            break;
        }
    }

    if (teamStartIndex === -1) return;

    // Insert new row after the team's last row
    const newRow = rows[teamEndIndex].parentNode.insertRow(teamEndIndex + 1);

    const cell1 = newRow.insertCell(0);
    const cell2 = newRow.insertCell(1);

    cell1.textContent = memberName;
    cell2.textContent = memberStatus;

    // incrementer le rowspan of the team cell
    teamCell.setAttribute('rowspan', rowspan + 1);

    // vider les champs du formulaire
    document.getElementById('selectTeam').value = '';
    document.getElementById('memberName').value = '';
    document.getElementById('memberStatus').value = '';
    document.getElementById('memberName').focus(); // focus sur le premier champ
});

// Handle creating new team
document.getElementById('newTeamForm').addEventListener('submit', function (e) {
    e.preventDefault();

    const teamName = document.getElementById('newTeamName').value;
    const memberName = document.getElementById('newMemberName').value;
    const memberStatus = document.getElementById('newMemberStatus').value;

    const table = document.querySelector('table');
    const newRow = table.insertRow();

    const cell1 = newRow.insertCell(0); // return type of insertCell is a td element
    const cell2 = newRow.insertCell(1);
    const cell3 = newRow.insertCell(2);

    cell1.textContent = teamName;
    cell1.className = 'premiere_colonne';
    cell2.textContent = memberName;
    cell3.textContent = memberStatus;

    // Add to dropdown for future joining pour les nouvelles equipes
    const selectTeam = document.getElementById('selectTeam');
    const option = document.createElement('option');
    option.value = teamName;
    option.textContent = teamName;
    selectTeam.appendChild(option);

    // vider les champs du formulaire
    document.getElementById('newTeamName').value = '';
    document.getElementById('newMemberName').value = '';
    document.getElementById('newMemberStatus').value = '';
    document.getElementById('newTeamName').focus();
});