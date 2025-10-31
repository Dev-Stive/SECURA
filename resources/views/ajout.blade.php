<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ajout</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/contacts.css') }}">
</head>
<body>
<div class="contacts-wrap">
    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="contacts-header">
        <div class="left">
            <button class="btn primary"><i class="fas fa-plus-circle"></i> AJOUTER DES CONTACTS</button>
            <button class="btn outline"><i class="fas fa-link"></i> URL DE PARTAGE</button>
        </div>
    </div>

    <?
    $data = [''];

    ?>

<script>


</script>
    <div class="tabs" role="tablist" aria-label="filtres">
        <div class="tab active"><a href='/ajout'>Tout </a><span style="color:var(--muted);font-weight:600;margin-left:8px">(2)</span></div>
        <div class="tab"><a href='/ajout?status=non%20envoye'>Non envoye</a> <span style="color:var(--muted);margin-left:8px">(2)</span></div>
        <div class="tab"><a href='/ajout?status=envoye'>envoye</a> <span style="color:var(--muted);margin-left:8px">(0)</span></div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th style="width:40px"><input type="checkbox" aria-label="select all"></th>
                <th class="name-col">Nom</th>
                <th class="email-col">Adresse E-mail</th>
                <th class="phone-col">Téléphone</th>
                <th style="width:160px">Statut</th>
                <th style="width:120px">Tags</th>
                <th style="width:120px">Actions</th>
            </tr>
            </thead>
            <tbody>
                @if ($user->count()>0)
                    @foreach ($user as $use)   
                        <tr>
                            <td><input type="checkbox"></td>
                            <td class="name-col">{{ $use->noms }}</td>
                            <td class="email-col">{{ $use->email }}</td>
                            <td class="phone-col">{{$use->telephone}}</td>
                            <td class="status">{{ $use->status }}</td>
                            <td style="color:var(--green)">+ Tag</td>
                            <td class="actions"><button class="btn green small">ENVOYER</button></td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="7" style="text-align:center; padding:20px;">Aucun utilisateur trouvé.</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    <div class="contacts-footer">2 Personnes (0 sélectionnées)</div>
</div>

<!-- Modal de choix -->
<div id="choixModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Ajouter des contacts</h2>
            <span class="close">&times;</span>
        </div>
        <div class="modal-body">
            <div class="option-container">
                <label class="option-label">
                    <input type="radio" name="optionContact" value="csv">
                    <div class="option-content">
                        <i class="fas fa-file-csv"></i>
                        <span>Importer un fichier CSV</span>
                    </div>
                </label>
                <label class="option-label">
                    <input type="radio" name="optionContact" value="manuel">
                    <div class="option-content">
                        <i class="fas fa-user-plus"></i>
                        <span>Ajouter un invité manuellement</span>
                    </div>
                </label>
            </div>
            <div class="modal-footer">
                <button class="btn outline" onclick="closeModal('choixModal')">Annuler</button>
                <button class="btn primary" onclick="handleOptionChoice()">Continuer</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal du formulaire -->
<div id="formModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Ajouter un invité</h2>
            <span class="close" onclick="closeModal('formModal')">&times;</span>
        </div>
        <div class="modal-body">
            <form id="inviteForm" class="form-grid" action="{{ route('ajout.store') }}" method="POST">
                @csrf
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="form-group">
                    <label for="noms">Nom complet <span class="required">*</span></label>
                    <input type="text" id="noms" name="noms" required value="{{ old('noms') }}">
                    @error('noms')
                        <span class="error-message">{{ $message }}</span>
                    @enderror
                </div>
                <div class="form-group">
                    <label for="email">Adresse E-mail <span class="required">*</span></label>
                    <input type="email" id="email" name="email" required value="{{ old('email') }}">
                    @error('email')
                        <span class="error-message">{{ $message }}</span>
                    @enderror
                </div>
                <div class="form-group">
                    <label for="telephone">Téléphone <span class="required">*</span></label>
                    <input type="tel" id="telephone" name="telephone" required value="{{ old('telephone') }}">
                    @error('telephone')
                        <span class="error-message">{{ $message }}</span>
                    @enderror
                </div>
                <div class="form-group">
                    <label for="tags">Tags</label>
                    <input type="text" id="tags" name="tags" placeholder="Séparez les tags par des virgules">
                </div>
            </form>
            <div class="modal-footer">
                <button class="btn outline" onclick="closeModal('formModal')">Annuler</button>
                <button class="btn primary" onclick="submitForm()">Enregistrer</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal d'importation CSV -->
<div id="csvModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Importer un fichier CSV</h2>
            <span class="close" onclick="closeModal('csvModal')">&times;</span>
        </div>
        <div class="modal-body">
            <form id="csvForm" class="form-grid" action="{{ route('ajout.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="csv-instructions">
                    <p>Votre fichier CSV doit contenir les colonnes suivantes :</p>
                    <ul>
                        <li>noms</li>
                        <li>email</li>
                        <li>telephone</li>
                    </ul>
                </div>
                <div class="form-group">
                    <label for="csvFile">Sélectionnez votre fichier CSV <span class="required">*</span></label>
                    <div class="file-upload-wrapper">
                        <input type="file" id="csvFile" name="csvFile" accept=".csv" required>
                    </div>
                    @error('csvFile')
                        <span class="error-message">{{ $message }}</span>
                    @enderror
                </div>
            </form>
            <div class="modal-footer">
                <button class="btn outline" onclick="closeModal('csvModal')">Annuler</button>
                <button class="btn primary" onclick="submitCsvForm()">Importer</button>
            </div>
        </div>
    </div>
</div>

<style>
/* Styles pour les modals */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1000;
    animation: fadeIn 0.3s;
}

.modal-content {
    position: relative;
    background: #fff;
    margin: 50px auto;
    max-width: 600px;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    animation: slideIn 0.3s;
}

.modal-header {
    padding: 20px 24px;
    border-bottom: 1px solid var(--border);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h2 {
    margin: 0;
    font-size: 1.25rem;
    color: #333;
}

.close {
    font-size: 24px;
    color: var(--muted);
    cursor: pointer;
    transition: color 0.2s;
}

.close:hover {
    color: #333;
}

.modal-body {
    padding: 24px;
}

.modal-footer {
    padding: 16px 24px;
    border-top: 1px solid var(--border);
    display: flex;
    justify-content: flex-end;
    gap: 12px;
}

/* Styles pour les options */
.option-container {
    display: grid;
    gap: 16px;
    margin-bottom: 24px;
}

.option-label {
    cursor: pointer;
    display: block;
}

.option-label input[type="radio"] {
    display: none;
}

.option-content {
    padding: 20px;
    border: 2px solid var(--border);
    border-radius: 8px;
    display: flex;
    align-items: center;
    gap: 16px;
    transition: all 0.2s;
}

.option-content i {
    font-size: 24px;
    color: var(--primary);
}

.option-label input[type="radio"]:checked + .option-content {
    border-color: var(--primary);
    background: rgba(52, 152, 219, 0.1);
}

/* Styles pour le formulaire */
.form-grid {
    display: grid;
    gap: 20px;
    margin-bottom: 24px;
}

.form-group {
    display: grid;
    gap: 8px;
}

.form-group label {
    color: #333;
    font-weight: 500;
}

.required {
    color: #e74c3c;
    margin-left: 4px;
}

.form-group input {
    padding: 10px 12px;
    border: 1px solid var(--border);
    border-radius: 6px;
    font-size: 14px;
    transition: all 0.2s;
}

.form-group input:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
}

/* Styles pour l'importation CSV */
.csv-instructions {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.csv-instructions p {
    margin: 0 0 10px 0;
    color: #495057;
}

.csv-instructions ul {
    margin: 0;
    padding-left: 20px;
    color: #6c757d;
}

.file-upload-wrapper {
    position: relative;
    width: 100%;
    height: 100px;
    border: 2px dashed var(--border);
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8f9fa;
    transition: all 0.3s ease;
}

.file-upload-wrapper:hover {
    border-color: var(--primary);
    background: rgba(52, 152, 219, 0.1);
}

.file-upload-wrapper input[type="file"] {
    width: 100%;
    height: 100%;
    opacity: 0;
    position: absolute;
    top: 0;
    left: 0;
    cursor: pointer;
}

.file-upload-wrapper::after {
    content: 'Glissez votre fichier CSV ici ou cliquez pour sélectionner';
    position: absolute;
    color: #6c757d;
    font-size: 14px;
    text-align: center;
    pointer-events: none;
}

.alert {
    padding: 15px;
    margin-bottom: 20px;
    border: 1px solid transparent;
    border-radius: 4px;
}

.alert-danger {
    color: #721c24;
    background-color: #f8d7da;
    border-color: #f5c6cb;
}

.alert-success {
    color: #155724;
    background-color: #d4edda;
    border-color: #c3e6cb;
}

.alert ul {
    margin: 0;
    padding-left: 20px;
}

.error-message {
    color: #dc3545;
    font-size: 12px;
    margin-top: 5px;
}

/* Animations */
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideIn {
    from { transform: translateY(-20px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

@media (max-width: 640px) {
    .modal-content {
        margin: 20px;
    }
}
</style>

<script>
// Ouverture du modal de choix lors du clic sur le bouton "Ajouter des contacts"
document.querySelector('.btn.primary').addEventListener('click', function() {
    document.getElementById('choixModal').style.display = 'block';
});

// Fermeture des modals
function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Gestion du choix de l'option
function handleOptionChoice() {
    const selectedOption = document.querySelector('input[name="optionContact"]:checked');
    if (!selectedOption) {
        alert('Veuillez sélectionner une option');
        return;
    }

    if (selectedOption.value === 'manuel') {
        // Ouvrir le modal du formulaire
        document.getElementById('choixModal').style.display = 'none';
        document.getElementById('formModal').style.display = 'block';
    } else if (selectedOption.value === 'csv') {
        // Ouvrir le modal d'importation CSV
        document.getElementById('choixModal').style.display = 'none';
        document.getElementById('csvModal').style.display = 'block';
        fileInput.click();
        
        fileInput.onchange = function(e) {
            const file = e.target.files[0];
            if (file) {
                // Ici, vous pouvez ajouter la logique pour traiter le fichier CSV
                console.log('Fichier CSV sélectionné:', file.name);
                closeModal('choixModal');
            }
        };
    }
}

// Fermeture des modals en cliquant sur la croix ou en dehors
window.onclick = function(event) {
    const modals = document.getElementsByClassName('modal');
    for (const modal of modals) {
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    }
}

// Soumission du formulaire CSV
function submitCsvForm() {
    const form = document.getElementById('csvForm');
    if (form.checkValidity()) {
        form.submit();
    } else {
        form.reportValidity();
    }
}

// Soumission du formulaire
function submitForm() {
    const form = document.getElementById('inviteForm');
    if (form.checkValidity()) {
        // Soumettre le formulaire au serveur
        form.submit();
    } else {
        form.reportValidity();
    }
}
</script>
    
</body>
</html>
