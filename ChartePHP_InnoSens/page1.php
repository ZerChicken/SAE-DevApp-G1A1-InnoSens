 <!-- partie html & head -->
 <?php require_once('./include/head.php'); ?>

 <!-- partie body -->
 <?php require_once('./include/header.php'); ?>

 <!-- Conteneur principal -->
 <div class="container-fluid flex-grow-1">
     <div class="row">

         <!-- partie menu -->
         <?php require_once('./include/menu.php'); ?>

         <!-- partie contenu principal -->
         <main role="main" class="col-md-9 ms-sm-auto col-lg-10 px-4">
             <h2>Formulaires avec différents types de champs</h2>
             <form>
                 <!-- Champ de texte -->
                 <div class="form-group">
                     <label for="exampleInputText">Texte</label>
                     <input type="text" class="form-control" id="exampleInputText" placeholder="Entrez du texte">
                 </div>
                 <!-- Champ email -->
                 <div class="form-group">
                     <label for="exampleInputEmail">Email</label>
                     <input type="email" class="form-control" id="exampleInputEmail" placeholder="Entrez votre email">
                 </div>
                 <!-- Champ mot de passe -->
                 <div class="form-group">
                     <label for="exampleInputPassword">Mot de passe</label>
                     <input type="password" class="form-control" id="exampleInputPassword" placeholder="Mot de passe">
                 </div>
                 <!-- Sélecteur -->
                 <div class="form-group">
                     <label for="exampleSelect">Sélection</label>
                     <select class="form-control" id="exampleSelect">
                         <option>Option 1</option>
                         <option>Option 2</option>
                         <option>Option 3</option>
                     </select>
                 </div>
                 <!-- Zone de texte -->
                 <div class="form-group">
                     <label for="exampleTextarea">Texte</label>
                     <textarea class="form-control" id="exampleTextarea" rows="3"></textarea>
                 </div>
                 <!-- Bouton d'envoi -->
                 <button type="submit" class="btn btn-primary">Envoyer</button>
             </form>
         </main>
    </div>
</div>

 <!-- Pied de page & fin html -->
 <?php require_once('./include/footer.php'); ?>