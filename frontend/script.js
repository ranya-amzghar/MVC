let API = 'http://localhost:8000/backend/api/api.php/sections';
document.addEventListener('DOMContentLoaded',()=>{
    let btnShow_form = document.querySelector('#btn-show-form');
    let form_Section = document.querySelector('#section-form');
    let form = document.querySelector('#form-categorie');
    let nom = document.querySelector('#cat-nom');
    let couleur = document.querySelector('#cat-couleur');
    let icone = document.querySelector('#cat-icone');
    let description = document.querySelector('#sec-description');
    let annuler = document.querySelector('#btn-cancel-form');
    let btnSubmit = document.getElementById('btn-submit');
    let table = document.querySelector('#table-categories-body');

    function setLoading(isLoading){
        btnSubmit.disabled = isLoading;
        if(isLoading){
            btnSubmit.textContent = 'Enregistrement';
        }else{
            btnSubmit.textContent = 'Enregistrer';
        }
    }

    function ShowToast(message, type='success'){
        let container = document.getElementById('container');
        let toast = document.createElement('div');

        toast.className= "text-white p-4 rounded-lg";
        if(type=== "success"){
            toast.classList.add("bg-green-600");
        }else{
            toast.classList.add("bg-red-600");
        }
        toast.textContent = message;

        container.appendChild(toast);

        setTimeout(()=>{
            toast.remove();
        }, 3000)
    }

    function ajouterSection(){
        fetch(API)
            .then(reponse => reponse.json())
            .then(section => {
                table.innerHTML = "";
                section.forEach(sec => {
                    table.insertAdjacentHTML('beforeend',`<tr><td class="p-4 text-sm font-semibold text-gray-500 uppercase">${sec.nom}</td><td class="p-4 text-sm font-semibold text-gray-500 uppercase">${sec.description}</td><td class="p-4 text-sm font-semibold text-gray-500 uppercase">${sec.couleur}</td><td class="p-4 text-sm font-semibold text-gray-500 uppercase">${sec.icone}</td></tr>`)
                });
            })

    }

    btnShow_form.addEventListener('click',()=>{
        form_Section.classList.remove('hidden');
    });

    annuler.addEventListener('click',()=>{
        form_Section.classList.add('hidden');
    });

    
form.addEventListener('submit', (event) => {
    event.preventDefault();

    setLoading(true);

    let section = {nom: nom.value, description: description.value, couleur: couleur.value, icone: icone.value};
    fetch(API, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(section)
    })
    .then(async response => {
        let result = await response.json();
        if (!response.ok) {
            throw new Error(result.message);
        }
        return result;
    })
    .then(result => {
        ShowToast(result.message || "Section enregistrée avec succès", "success");
        form.reset();
        form_Section.classList.add('hidden');
        ajouterSection();
    })
    .catch(error => {
        ShowToast(error.message, "error");
        console.log(error);
    })
    .finally(() => {
        setLoading(false);
    });
});

    ajouterSection();
})