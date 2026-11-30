
<?php require_once('./include/head.php'); ?>
<?php require_once('./include/header.php'); ?>

<!-- contenu principal -->
<main role="main" class="container py-4 flex-grow-1">
    <h2>Formulaires avec différents types de champs</h2>
    <form>
        <div class="mb-3">
            <label for="exampleInputText" class="form-label">Texte</label>
            <input type="text" class="form-control" id="exampleInputText" placeholder="Entrez du texte">
        </div>
        <div class="mb-3">
            <label for="exampleInputEmail" class="form-label">Email</label>
            <input type="email" class="form-control" id="exampleInputEmail" placeholder="Entrez votre email">
        </div>
        <div class="mb-3">
            <label for="exampleInputPassword" class="form-label">Mot de passe</label>
            <input type="password" class="form-control" id="exampleInputPassword" placeholder="Mot de passe">
        </div>
        <div class="mb-3">
            <label for="exampleSelect" class="form-label">Sélection</label>
            <select class="form-select" id="exampleSelect">
                <option>Option 1</option>
                <option>Option 2</option>
                <option>Option 3</option>
            </select>
        </div>
        <div class="mb-3">
            <label for="exampleTextarea" class="form-label">Texte</label>
            <textarea class="form-control" id="exampleTextarea" rows="3"></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Envoyer</button>
    </form>
</main>

<?php require_once('./include/footer.php'); ?>
