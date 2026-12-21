@php($emptyDocumentsLabel = $passager ? 'Aucun nouveau document sélectionné.' : 'Aucun document supplémentaire ajouté.')

<div class="dossiers-document-upload-grid">
    @foreach (['passeport' => 'Fichier passeport', 'visa' => 'Fichier visa', 'photo' => 'Photo d’identité'] as $type => $label)
        <div class="field">
            <label for="passager-{{ $type }}">{{ $label }}</label>
            <input id="passager-{{ $type }}" name="{{ $type }}" type="file" accept="{{ $type === 'photo' ? '.jpg,.jpeg,.png' : '.pdf,.jpg,.jpeg,.png' }}">
            @if ($document = $documents->get($type))
                <a class="dossiers-document-available" href="{{ route('passager-documents.preview', [$passager, $document]) }}" aria-label="Voir le fichier actuel ({{ $label }})">Voir le fichier actuel</a>
            @endif
            @error($type)
                <span class="voyages-field-error" role="alert">{{ $message }}</span>
            @enderror
        </div>
    @endforeach
    <div class="dossiers-additional-documents">
        <span class="dossiers-additional-documents-label">Documents supplémentaires</span>
        @foreach ($additionalDocumentTypes as $type => $label)
            @if ($document = $documents->get($type))
                <a class="dossiers-document-row" href="{{ route('passager-documents.preview', [$passager, $document]) }}">
                    <span>{{ $label }}</span>
                    <span class="dossiers-document-available">Voir le fichier actuel</span>
                </a>
            @endif
        @endforeach
        <div id="additional-document-controls" class="dossiers-additional-document-controls">
            <div class="field">
                <label for="additional-document-type">Type du document</label>
                <select id="additional-document-type"
                    name="documents_supplementaires[0][type]"
                    data-document-type>
                    <option value="">Choisir un type de document</option>
                    @foreach ($additionalDocumentTypes as $type => $label)
                        <option value="{{ $type }}" @selected(old('documents_supplementaires.0.type') === $type)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="additional-document-file">Fichier du document</label>
                <input id="additional-document-file"
                    name="documents_supplementaires[0][fichier]"
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png"
                    data-document-file
                    @disabled(blank(old('documents_supplementaires.0.type')))>
            </div>
        </div>
        <div id="staged-additional-documents" hidden></div>
        <div id="added-additional-documents" class="dossiers-added-documents" aria-live="polite" data-empty-label="{{ $emptyDocumentsLabel }}">
            <p class="dossiers-document-pending" data-empty-documents>{{ $emptyDocumentsLabel }}</p>
        </div>
        @foreach ($errors->getMessages() as $field => $messages)
            @if (str_starts_with($field, 'documents_supplementaires.'))
                <span class="voyages-field-error" role="alert">{{ $messages[0] }}</span>
            @endif
        @endforeach
    </div>
</div>
<p class="dossiers-document-upload-note" role="note">{{ $passager ? 'Sélectionnez les fichiers à ajouter ou à remplacer.' : 'Choisissez un type et un fichier pour ajouter le document à la liste.' }} Formats acceptés : PDF, JPG et PNG. Taille maximale : 10 Mo par fichier.</p>

<script>
    const additionalDocumentControls = document.querySelector('#additional-document-controls');
    const stagedAdditionalDocuments = document.querySelector('#staged-additional-documents');
    const addedAdditionalDocuments = document.querySelector('#added-additional-documents');

    if (additionalDocumentControls && stagedAdditionalDocuments && addedAdditionalDocuments) {
        let nextDocumentIndex = 1;

        const refreshAdditionalDocumentTypes = () => {
            const currentTypeSelect = additionalDocumentControls.querySelector('[data-document-type]');
            const usedTypes = new Set(Array.from(
                stagedAdditionalDocuments.querySelectorAll('[data-staged-type]')
            ).map(select => select.value));

            Array.from(currentTypeSelect.options).forEach(option => {
                option.disabled = option.value !== '' && usedTypes.has(option.value);
            });
        };

        const stageAdditionalDocument = (typeSelect, fileInput) => {
            const file = fileInput.files[0];
            const selectedType = typeSelect.value;

            if (!file || selectedType === '') {
                return;
            }

            const selectedLabel = typeSelect.options[typeSelect.selectedIndex].textContent.trim();
            const stagedType = typeSelect;
            const stagedFile = fileInput;
            const newTypeSelect = stagedType.cloneNode(true);
            newTypeSelect.id = 'additional-document-type';
            newTypeSelect.name = `documents_supplementaires[${nextDocumentIndex}][type]`;
            newTypeSelect.removeAttribute('data-staged-type');
            newTypeSelect.dataset.documentType = '';
            newTypeSelect.selectedIndex = 0;
            const newFileInput = stagedFile.cloneNode(false);
            newFileInput.id = 'additional-document-file';
            newFileInput.name = `documents_supplementaires[${nextDocumentIndex}][fichier]`;
            newFileInput.removeAttribute('hidden');
            newFileInput.dataset.documentFile = '';
            newFileInput.disabled = true;

            const stagedEntry = document.createElement('div');
            stagedEntry.dataset.stagedDocument = String(nextDocumentIndex);
            stagedType.replaceWith(newTypeSelect);
            stagedFile.replaceWith(newFileInput);
            stagedType.id = `staged-document-type-${nextDocumentIndex}`;
            stagedType.dataset.stagedType = '';
            stagedFile.id = `staged-document-file-${nextDocumentIndex}`;
            stagedFile.hidden = true;
            stagedEntry.append(stagedType, stagedFile);
            stagedAdditionalDocuments.append(stagedEntry);

            const addedDocument = document.createElement('div');
            addedDocument.className = 'dossiers-added-document';
            addedDocument.dataset.addedDocument = '';
            addedDocument.dataset.documentIndex = String(nextDocumentIndex);

            const addedDocumentCopy = document.createElement('span');
            addedDocumentCopy.className = 'dossiers-added-document-copy';
            const checkIcon = document.createElement('span');
            checkIcon.className = 'material-symbols-rounded';
            checkIcon.setAttribute('aria-hidden', 'true');
            checkIcon.textContent = 'check_circle';
            const addedDocumentName = document.createElement('strong');
            addedDocumentName.textContent = selectedLabel;
            const addedFileName = document.createElement('span');
            addedFileName.textContent = file.name;
            addedDocumentCopy.append(checkIcon, addedDocumentName, addedFileName);

            const removeButton = document.createElement('button');
            removeButton.className = 'button button-secondary dossiers-remove-document';
            removeButton.type = 'button';
            removeButton.dataset.removeDocument = '';
            removeButton.setAttribute('aria-label', `Supprimer ${selectedLabel}`);
            const removeIcon = document.createElement('span');
            removeIcon.className = 'material-symbols-rounded';
            removeIcon.setAttribute('aria-hidden', 'true');
            removeIcon.textContent = 'delete';
            removeButton.append(removeIcon);

            addedDocument.append(addedDocumentCopy, removeButton);
            const emptyMessage = addedAdditionalDocuments.querySelector('[data-empty-documents]');

            if (emptyMessage) {
                emptyMessage.remove();
            }

            addedAdditionalDocuments.append(addedDocument);

            nextDocumentIndex += 1;
            refreshAdditionalDocumentTypes();
        };

        additionalDocumentControls.addEventListener('change', event => {
            const typeSelect = event.target.closest('[data-document-type]');

            if (typeSelect) {
                const fileInput = additionalDocumentControls.querySelector('[data-document-file]');
                fileInput.disabled = typeSelect.value === '';

                if (fileInput.disabled) {
                    fileInput.value = '';
                }

                return;
            }

            const fileInput = event.target.closest('[data-document-file]');

            if (fileInput) {
                const currentTypeSelect = additionalDocumentControls.querySelector('[data-document-type]');
                stageAdditionalDocument(currentTypeSelect, fileInput);
            }
        });

        addedAdditionalDocuments.addEventListener('click', event => {
            const removeButton = event.target.closest('[data-remove-document]');

            if (removeButton) {
                const addedDocument = removeButton.closest('[data-added-document]');
                const documentIndex = addedDocument.dataset.documentIndex;
                stagedAdditionalDocuments.querySelector(`[data-staged-document="${documentIndex}"]`).remove();
                addedDocument.remove();
            }

            if (addedAdditionalDocuments.querySelector('[data-added-document]') === null) {
                const emptyMessage = document.createElement('p');
                emptyMessage.className = 'dossiers-document-pending';
                emptyMessage.dataset.emptyDocuments = '';
                emptyMessage.textContent = addedAdditionalDocuments.dataset.emptyLabel;
                addedAdditionalDocuments.append(emptyMessage);
            }

            refreshAdditionalDocumentTypes();
        });
    }
</script>
