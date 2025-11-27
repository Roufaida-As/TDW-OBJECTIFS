let teamsData = [
    {
        name: "Team 1",
        members: [
            { name: "Member 1", status: "Professor (Head of team)" },
            { name: "Member 2", status: "MCA" },
            { name: "Member 3", status: "MCB" },
            { name: "Member 4", status: "PhD" },
            { name: "Member 5", status: "PhD" }
        ]
    },
    {
        name: "Team 2",
        members: [
            { name: "Member 1", status: "MCA (Head of team)" },
            { name: "Member 2", status: "Professor" },
            { name: "Member 3", status: "MCB" },
            { name: "Member 4", status: "MCB" },
            { name: "Member 5", status: "MAA" }
        ]
    },
    {
        name: "Team 3",
        members: [
            { name: "Member 1", status: "Professor (Head of team)" },
            { name: "Member 2", status: "MCA" },
            { name: "Member 3", status: "MCB" },
            { name: "Member 4", status: "MAB" }
        ]
    }
];

// Keep original data for reset
let originalTeamsData = JSON.parse(JSON.stringify(teamsData));

// Search and sort state
let searchFilters = { team: '', member: '', status: '' };
let currentSort = { column: null, order: 1 }; // Only one active sort at a time

$(document).ready(function () {
    // Initial render
    updateTeamDropdown();
    renderTable();

    // Switch between forms
    $('input[name="option"]').on('change', function () {
        if ($(this).val() === 'join') {
            $('#joinTeamForm').show();
            $('#newTeamForm').hide();
        } else {
            $('#joinTeamForm').hide();
            $('#newTeamForm').show();
        }
    });

    // Join existing team
    $('#joinTeamForm').on('submit', function (e) {
        e.preventDefault(); // this for preventing the default form submission behavior which is 

        const teamName = $('#selectTeam').val();
        const memberName = $('#memberName').val();
        const memberStatus = $('#memberStatus').val();

        // Find team in data array
        const team = teamsData.find(t => t.name === teamName);
        if (team) {
            // ajoute le membre à l'équipe
            team.members.push({ name: memberName, status: memberStatus });

            // ajout au tableau
            renderTable();

            // Clear form
            $('#selectTeam, #memberName, #memberStatus').val('');
            $('#memberName').focus();
        }
    });

    // Create new team
    $('#newTeamForm').on('submit', function (e) {
        e.preventDefault();

        const teamName = $('#newTeamName').val();
        const memberName = $('#newMemberName').val();
        const memberStatus = $('#newMemberStatus').val();

        // Add new team to data array
        teamsData.push({
            name: teamName,
            members: [{ name: memberName, status: memberStatus }]
        });

        // Update dropdown and re shape the table
        updateTeamDropdown();
        renderTable();

        // Clear form
        $('#newTeamName, #newMemberName, #newMemberStatus').val('');
        $('#newTeamName').focus();
    });

    // Search functionality , keyup event for real-time filtering
    $('#searchTeam, #searchMember, #searchStatus').on('keyup', function () {
        searchFilters.team = $('#searchTeam').val().toLowerCase().trim();
        searchFilters.member = $('#searchMember').val().toLowerCase().trim();
        searchFilters.status = $('#searchStatus').val().toLowerCase().trim();
        renderTable();
    });

    // Sort functionality
    $('.sort-btn').on('click', function () {
        const column = $(this).data('column');

        // If clicking the same column, toggle order
        if (currentSort.column === column) {
            currentSort.order *= -1;
        } else {
            // New column selected, reset to ascending
            currentSort.column = column;
            currentSort.order = 1;
        }

        // Update all button texts - clear previous arrows
        $('.sort-btn').each(function () {
            const text = $(this).text().replace(/[↑↓]/g, '').trim();
            $(this).text(text);
        });

        // Add arrow to current sorted column
        const btnText = $(this).text();
        const direction = currentSort.order === 1 ? '↑' : '↓';
        $(this).text(btnText + ' ' + direction);

        renderTable();
    });

    // Reset button
    $('.reset-btn').on('click', function () {
        // Reset search filters
        searchFilters = { team: '', member: '', status: '' };
        $('#searchTeam, #searchMember, #searchStatus').val('');

        // Reset sort state
        currentSort = { column: null, order: 1 };
        
        // Clear all sort arrows
        $('.sort-btn').each(function () {
            const text = $(this).text().replace(/[↑↓]/g, '').trim();
            $(this).text(text);
        });

        // Restore original data
        teamsData = JSON.parse(JSON.stringify(originalTeamsData));

        // Re-render
        updateTeamDropdown();
        renderTable();
    });
});

// Update team dropdown options
function updateTeamDropdown() {
    const $select = $('#selectTeam');
    $select.find('option:not(:first)').remove(); // the reason of this line is to keep the first option "Select a team" and 
    teamsData.forEach(team => {
        $select.append($('<option></option>').val(team.name).text(team.name));
    });
}

// Main render function
function renderTable() {
    let dataToDisplay = JSON.parse(JSON.stringify(teamsData));

    // Apply filtering first
    if (searchFilters.team || searchFilters.member || searchFilters.status) {
        dataToDisplay = dataToDisplay.map(team => {
            // Check if team name matches
            const teamMatches = !searchFilters.team ||
                team.name.toLowerCase().includes(searchFilters.team);  // teamMatches will be true if no team filter or if it matches

            if (!teamMatches && searchFilters.team) {
                return null; // Skip this team entirely
            }

            // Filter members
            const filteredMembers = team.members.filter(member => {
                const memberMatches = !searchFilters.member ||
                    member.name.toLowerCase().includes(searchFilters.member);
                const statusMatches = !searchFilters.status ||
                    member.status.toLowerCase().includes(searchFilters.status);

                return memberMatches && statusMatches;
            });

            if (filteredMembers.length === 0) {
                return null;
            }

            return { ...team, members: filteredMembers };
        }).filter(team => team !== null); // Remove null teams
    }

    // Flatten data for independent sorting
    let flattenedData = [];
    dataToDisplay.forEach(team => {
        team.members.forEach(member => {
            flattenedData.push({
                teamName: team.name,
                memberName: member.name,
                status: member.status
            });
        });
    });

    // Apply independent sorting based on current column
    if (currentSort.column === 'team') {
        flattenedData.sort((a, b) => {
            return currentSort.order * a.teamName.localeCompare(b.teamName);
        });
    } else if (currentSort.column === 'member') {
        flattenedData.sort((a, b) => {
            return currentSort.order * a.memberName.localeCompare(b.memberName);
        });
    } else if (currentSort.column === 'status') {
        flattenedData.sort((a, b) => {
            return currentSort.order * a.status.localeCompare(b.status);
        });
    }

    // Group by team for rendering with rowspan
    let groupedData = [];
    let currentTeam = null;
    flattenedData.forEach(row => {
        if (currentTeam === null || currentTeam.name !== row.teamName) {
            currentTeam = {
                name: row.teamName,
                members: []
            };
            groupedData.push(currentTeam);
        }
        currentTeam.members.push({
            name: row.memberName,
            status: row.status
        });
    });

    // Render HTML
    const $tbody = $('#tableBody');
    $tbody.empty();

    groupedData.forEach(team => {
        team.members.forEach((member, index) => {
            const $row = $('<tr></tr>');

            // First row of team includes team name cell with rowspan
            if (index === 0) {
                const $teamCell = $('<td></td>')
                    .text(team.name)
                    .addClass('premiere_colonne')
                    .attr('rowspan', team.members.length);
                $row.append($teamCell);
            }

            // All rows include member name and status
            $row.append($('<td></td>').text(member.name));
            $row.append($('<td></td>').text(member.status));

            $tbody.append($row);
        });
    });
}