<script setup>
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { createWorker } from 'tesseract.js';

const form = useForm({
    nom: '',
    prenom: '',
    cip: '',
    formateurs: 'Benjamin SINAMA, Ansoitti Ali, Stéphanie PAYET, Christine CORRAL',
    notes_brutes: '',
    texte_ocr: '',
});

// État pour l'OCR
const uploadedFiles = ref([]);
const isProcessing = ref(false);
const ocrProgress = ref(0);
const ocrStatus = ref('');

// Ajouter des fichiers (IMAGES UNIQUEMENT)
const handleFileUpload = (event) => {
    const files = Array.from(event.target.files);
    files.forEach(file => {
        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = (e) => {
                uploadedFiles.value.push({
                    id: Date.now() + Math.random(),
                    file: file,
                    preview: e.target.result,
                    name: file.name,
                    text: '',
                    status: 'pending'
                });
            };
            reader.readAsDataURL(file);
        }
    });
    event.target.value = '';
};

// Supprimer un fichier
const removeFile = (fileId) => {
    uploadedFiles.value = uploadedFiles.value.filter(f => f.id !== fileId);
};

// Traiter tous les fichiers avec OCR
const processAllFiles = async () => {
    if (uploadedFiles.value.length === 0) return;
    
    isProcessing.value = true;
    ocrProgress.value = 0;
    
    const worker = await createWorker('fra', 1, {
        logger: (m) => {
            if (m.status === 'recognizing text') {
                ocrProgress.value = Math.round(m.progress * 100);
            }
        }
    });
    
    let allText = [];
    
    for (let i = 0; i < uploadedFiles.value.length; i++) {
        const fileData = uploadedFiles.value[i];
        ocrStatus.value = `Traitement de ${fileData.name} (${i + 1}/${uploadedFiles.value.length})...`;
        fileData.status = 'processing';
        
        try {
            const { data: { text } } = await worker.recognize(fileData.preview);
            fileData.text = text;
            fileData.status = 'completed';
            allText.push(`\n=== ${fileData.name} ===\n${text}`);
        } catch (error) {
            console.error('Erreur OCR:', error);
            fileData.status = 'error';
        }
    }
    
    await worker.terminate();
    
    // Stocker le texte extrait
    if (allText.length > 0) {
        form.texte_ocr = allText.join('\n\n');
    }
    
    isProcessing.value = false;
    ocrStatus.value = 'Extraction terminée !';
    
    setTimeout(() => {
        ocrStatus.value = '';
        ocrProgress.value = 0;
    }, 2000);
};

// Effacer tous les fichiers
const clearAllFiles = () => {
    uploadedFiles.value = [];
    form.texte_ocr = '';
    ocrProgress.value = 0;
    ocrStatus.value = '';
};

const submit = () => {
    form.post(route('bilans-mpi.store'));
};
</script>

<template>
    <div class="min-h-screen bg-gradient-to-br from-blue-50 via-indigo-50 to-purple-50 py-8 px-4 sm:px-6 lg:px-8">
        <div class="max-w-5xl mx-auto">
            <!-- Header -->
            <div class="bg-white rounded-2xl shadow-xl p-8 mb-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900 mb-2">
                            Bilan MPI - Phase 1
                        </h1>
                        <p class="text-gray-600">
                            Dispositif Mobilisation vers la Professionnalisation et l'Insertion
                        </p>
                        <p class="text-sm text-gray-500 mt-1">
                            Australe Formation CFA - La Réunion
                        </p>
                    </div>
                    <div class="hidden md:block">
                        <div class="w-20 h-20 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center">
                            <svg class="w-12 h-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Formulaire -->
            <form @submit.prevent="submit" class="space-y-6">
                <!-- Informations Apprenant -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center mb-5">
                        <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <h2 class="text-xl font-semibold text-gray-800">
                            Informations de l'Apprenant
                        </h2>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Nom <span class="text-red-500">*</span>
                            </label>
                            <input
                                v-model="form.nom"
                                type="text"
                                required
                                placeholder="Ex: TAMBON"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                            />
                            <div v-if="form.errors.nom" class="text-red-500 text-sm mt-1">
                                {{ form.errors.nom }}
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Prénom <span class="text-red-500">*</span>
                            </label>
                            <input
                                v-model="form.prenom"
                                type="text"
                                required
                                placeholder="Ex: Djbarlen"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                            />
                            <div v-if="form.errors.prenom" class="text-red-500 text-sm mt-1">
                                {{ form.errors.prenom }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Informations CIP et Formateurs -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center mb-5">
                        <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                        <h2 class="text-xl font-semibold text-gray-800">
                            Équipe Pédagogique
                        </h2>
                    </div>
                    
                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                CIP (Conseiller en Insertion Professionnelle) <span class="text-red-500">*</span>
                            </label>
                            <input
                                v-model="form.cip"
                                type="text"
                                required
                                placeholder="Ex: Jean MARTIN"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent transition"
                            />
                            <div v-if="form.errors.cip" class="text-red-500 text-sm mt-1">
                                {{ form.errors.cip }}
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Formateurs <span class="text-red-500">*</span>
                            </label>
                            <textarea
                                v-model="form.formateurs"
                                required
                                rows="2"
                                placeholder="Listez les formateurs (séparés par des virgules)"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent transition"
                            ></textarea>
                            <p class="text-xs text-gray-500 mt-1">
                                Ex: Benjamin SINAMA, Ansoitti Ali, Stéphanie PAYET
                            </p>
                            <div v-if="form.errors.formateurs" class="text-red-500 text-sm mt-1">
                                {{ form.errors.formateurs }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Scanner de Documents OCR (IMAGES UNIQUEMENT) -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center justify-between mb-5">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center mr-3">
                                <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-xl font-semibold text-gray-800">
                                    Scanner des Images (OCR)
                                </h2>
                                <p class="text-xs text-gray-500">
                                    Téléchargez vos photos de notes manuscrites ou documents scannés
                                </p>
                            </div>
                        </div>
                        <button
                            v-if="uploadedFiles.length > 0"
                            type="button"
                            @click="clearAllFiles"
                            class="text-sm text-red-600 hover:text-red-800 font-medium transition"
                        >
                            Tout effacer
                        </button>
                    </div>

                    <!-- Zone d'upload -->
                    <div class="space-y-4">
                        <label class="relative block">
                            <input
                                type="file"
                                accept="image/*"
                                multiple
                                @change="handleFileUpload"
                                class="hidden"
                            />
                            <div class="border-2 border-dashed border-orange-300 rounded-xl p-8 text-center cursor-pointer hover:border-orange-500 hover:bg-orange-50 transition-all duration-200">
                                <div class="flex flex-col items-center">
                                    <svg class="w-16 h-16 text-orange-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                    </svg>
                                    <p class="text-lg font-medium text-gray-700 mb-1">
                                        Cliquez pour ajouter des images
                                    </p>
                                    <p class="text-sm text-gray-500">
                                        ou glissez-déposez vos images ici
                                    </p>
                                    <p class="text-xs text-gray-400 mt-2">
                                        JPG, PNG, GIF (plusieurs images possibles)
                                    </p>
                                </div>
                            </div>
                        </label>

                        <!-- Liste des fichiers -->
                        <div v-if="uploadedFiles.length > 0" class="space-y-3">
                            <div
                                v-for="file in uploadedFiles"
                                :key="file.id"
                                class="bg-gradient-to-r from-orange-50 to-yellow-50 rounded-lg p-4 flex items-center space-x-4 border border-orange-200"
                            >
                                <!-- Miniature -->
                                <img
                                    :src="file.preview"
                                    :alt="file.name"
                                    class="w-20 h-20 object-cover rounded-lg border-2 border-white shadow-sm flex-shrink-0"
                                />
                                
                                <!-- Informations -->
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-800 truncate">
                                        {{ file.name }}
                                    </p>
                                    <span
                                        :class="{
                                            'bg-gray-200 text-gray-700': file.status === 'pending',
                                            'bg-blue-100 text-blue-700': file.status === 'processing',
                                            'bg-green-100 text-green-700': file.status === 'completed',
                                            'bg-red-100 text-red-700': file.status === 'error'
                                        }"
                                        class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium mt-1"
                                    >
                                        <svg v-if="file.status === 'processing'" class="animate-spin w-3 h-3 mr-1" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        {{ file.status === 'pending' ? 'En attente' : file.status === 'processing' ? 'Traitement...' : file.status === 'completed' ? 'Extrait' : 'Erreur' }}
                                    </span>
                                </div>
                                
                                <!-- Bouton supprimer -->
                                <button
                                    type="button"
                                    @click="removeFile(file.id)"
                                    class="text-red-500 hover:text-red-700 transition flex-shrink-0"
                                >
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Bouton de traitement OCR -->
                        <div v-if="uploadedFiles.length > 0" class="flex items-center justify-between p-4 bg-gradient-to-r from-orange-100 to-yellow-100 rounded-lg border border-orange-200">
                            <div>
                                <p class="text-sm font-medium text-gray-800">
                                    {{ uploadedFiles.length }} image(s) prête(s) à être traitée(s)
                                </p>
                                <p v-if="ocrStatus" class="text-xs text-orange-700 mt-1">
                                    {{ ocrStatus }}
                                </p>
                            </div>
                            <button
                                type="button"
                                @click="processAllFiles"
                                :disabled="isProcessing"
                                class="px-6 py-3 bg-gradient-to-r from-orange-500 to-orange-600 text-white font-semibold rounded-lg shadow-md hover:from-orange-600 hover:to-orange-700 disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-200 transform hover:scale-105"
                            >
                                <span v-if="isProcessing" class="flex items-center">
                                    <svg class="animate-spin w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    {{ ocrProgress }}%
                                </span>
                                <span v-else class="flex items-center">
                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    Extraire le texte
                                </span>
                            </button>
                        </div>

                        <!-- Barre de progression -->
                        <div v-if="isProcessing" class="w-full bg-gray-200 rounded-full h-2">
                            <div
                                class="bg-gradient-to-r from-orange-500 to-orange-600 h-2 rounded-full transition-all duration-300"
                                :style="{ width: ocrProgress + '%' }"
                            ></div>
                        </div>

                        <!-- Info box -->
                        <div class="mt-3 p-3 bg-orange-50 rounded-lg border border-orange-200">
                            <p class="text-sm text-orange-800">
                                <strong>📸 Comment ça marche :</strong> Prenez en photo vos notes manuscrites ou scannez vos documents, puis cliquez sur "Extraire le texte". Le texte sera automatiquement ajouté à vos notes.
                            </p>
                            <ul class="text-xs text-orange-700 mt-2 ml-4 space-y-1">
                                <li>✓ Support JPG, PNG, GIF</li>
                                <li>✓ Notes manuscrites détectées</li>
                                <li>✓ Plusieurs images possibles</li>
                                <li>✓ Traitement 100% dans votre navigateur</li>
                            </ul>
                            <p class="text-xs text-orange-600 mt-2 font-medium">
                                💡 Pour les PDF : convertissez-les d'abord en images (un outil en ligne comme pdf2jpg.net)
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Notes Brutes -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center mb-5">
                        <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center mr-3">
                            <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                        </div>
                        <h2 class="text-xl font-semibold text-gray-800">
                            Notes Brutes du CIP
                        </h2>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Saisissez vos observations en style libre <span class="text-red-500">*</span>
                        </label>
                        <textarea
                            v-model="form.notes_brutes"
                            required
                            rows="15"
                            placeholder="Exemple de notes :

Parcours : Objectif devenir agent d'accueil. Freins : peu de confiance. Évolution positive avec accompagnement individualisé.

Conditions : Assiduité correcte sauf 2 absences justifiées. Engagement satisfaisant.

Méthodes : Ateliers participatifs + mise en situation réelle.

Module 1 Français : Difficultés orthographe début. Bonne progression. Degré : moyen
Module 2 Numérique : Très bon niveau, aide camarades. Degré : très bon
Module 3 Bureautique : Apprentissage Word et Excel. Objectifs atteints. Degré : bon
...

(Continuez pour tous les modules concernés)

Arrêt : Aucun"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition font-mono text-sm"
                        ></textarea>
                        <div class="mt-2 p-3 bg-purple-50 rounded-lg">
                            <p class="text-sm text-purple-800">
                                <strong>💡 Conseil :</strong> Écrivez librement vos observations ou utilisez l'OCR pour scanner vos notes. L'IA reformulera automatiquement en style professionnel :
                            </p>
                            <ul class="text-xs text-purple-700 mt-2 ml-4 space-y-1">
                                <li>✓ Style télégraphique accepté</li>
                                <li>✓ Abréviations comprises</li>
                                <li>✓ Notes désorganisées OK</li>
                                <li>✓ Texte extrait par OCR compatible</li>
                                <li>✓ Minimum 50 caractères requis</li>
                            </ul>
                        </div>
                        <div v-if="form.errors.notes_brutes" class="text-red-500 text-sm mt-1">
                            {{ form.errors.notes_brutes }}
                        </div>
                    </div>
                </div>

                <!-- Bouton de soumission -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-600">
                            <p class="font-medium">⚡ Génération automatique avec IA Groq</p>
                            <p class="text-xs">Le bilan sera structuré en format professionnel CIP</p>
                        </div>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-8 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-semibold rounded-lg shadow-lg hover:from-blue-700 hover:to-indigo-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-200 transform hover:scale-105"
                        >
                            <span v-if="form.processing" class="flex items-center">
                                <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Génération en cours...
                            </span>
                            <span v-else class="flex items-center">
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                                Générer le bilan MPI
                            </span>
                        </button>
                    </div>
                </div>

                <!-- Message d'erreur global -->
                <div v-if="form.errors.error" class="bg-red-50 border-l-4 border-red-500 p-4 rounded-lg">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-red-700">
                                {{ form.errors.error }}
                            </p>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>