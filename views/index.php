<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <title><?php echo isset($pageTitle) ? $pageTitle : 'Freelance Platform'; ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <header>
        <h1>Website genérico</h1>
        <nav>
            <a >Login</a>
            <a >Sign Up</a>
        </nav>
    </header>

    <main>
        <php if(!isset($_GET['category'])): ?>
        <section>
            <h2>Find your perfect freelancer match...</h2>
            <form action="/search" method="GET">
                <input type="search" name="search" placeholder="Search up your needs... we'll do the rest">
                <button type="submit">Serch</button>
            </form>
        </section>

        <section class="categories">
            <h2>Popular Categories </h2>
            <ul>
                <li>
                    <a href="index.php?category=webdev">
                        <img src="/assets/images/happyDog.png" >
                        <span>Web Dev</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?category=graphicdesign">
                        <img src="/assets/images/madDog.png" >
                        <span>Graphic Design</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?category=videoediting">
                        <img src="/assets/images/seriousDog.png" >
                        <span>Video Editing</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?category=datascience">
                        <img src="/assets/images/goldenDog.png" >
                        <span>Data Science</span>
                    </a>
                </li>
            </ul>
        </section>
        
        <?php else: 
            // This will load the category content
            $category = $_GET['category'];
            $pageTitle = ucwords(str_replace('-', ' ', $category)) . ' Freelancers';
            
            // You could include different content based on the category
            include 'templates/category.php';
        endif; ?>

    </main>

    
</body>

</html>