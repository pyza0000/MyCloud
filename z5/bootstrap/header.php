<?php
declare(strict_types=1);

require_once __DIR__ . '/sesja.php';
wymagajLogowania();
?>
<header>
<div class="container">
<nav class="navbar navbar-expand-md navbar-dark bg-primary fixed-top mt-0 mb-0 ms-0 me-0 pt-0 pb-0 ps-0 pe-0">
	<div class="container-fluid">
	
		<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#main_nav"  aria-expanded="false" aria-label="Toggle navigation">
			<span class="navbar-toggler-icon"></span>
		</button>
		<div class="collapse navbar-collapse" id="main_nav">
			<ul class="navbar-nav">
				<li class="nav-item dropdown">
					<a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Polecenia 1.x</a>
					<ul class="dropdown-menu">
						<li><a class="dropdown-item" href="polecenie1_1.php"> <img src="media/menu_icons/info.svg" height="18"> Polecenie 1.1 </a></li>
						<li><a class="dropdown-item" href="polecenie1_2.php"> <img src="media/menu_icons/help.svg" height="18"> Polecenie 1.2 </a></li>
					</ul>
				</li>
				<li class="nav-item dropdown">
					<a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Polecenia 2.x</a>
					<ul class="dropdown-menu">
						<li><a class="dropdown-item" href="polecenie2_1.php"> Polecenie 2.1 </a></li>
						<li><a class="dropdown-item" href="polecenie2_2.php"> Polecenie 2.2 </a></li>
					</ul>
				</li>
				<li class="nav-item dropdown">
					<a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Polecenia 3.x</a>
					<ul class="dropdown-menu">
						<li><a class="dropdown-item" href="polecenie3_1.php"> Polecenie 3.1 </a></li>
						<li><a class="dropdown-item" href="polecenie3_2.php"> Polecenie 3.2 </a></li>
                        <li><a class="dropdown-item" href="polecenie3_3.php">Polecenie 3.3</a></li>
                        <li>
                            <a class="dropdown-item" href="goscie.php">
                                Lista gości portalu
                            </a>
                        </li>
					</ul>
				</li>
                <li class="nav-item">
                    <a class="nav-link" href="cloud.php">MyCloud – mój dysk</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Monitorowanie usług</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="index1.php">Monitorowanie usług</a></li>
                        <li><a class="dropdown-item" href="dodaj1.php">Dodawanie hosta</a></li>
                        <li><a class="dropdown-item" href="kasuj1.php">Usuwanie hosta</a></li>
                    </ul>
                </li>
                <?php if (($_SESSION['is_admin'] ?? false) === true || strtolower((string)($_SESSION['username'] ?? '')) === 'admin'): ?>
                <li class="nav-item"><a class="nav-link" href="staff.php">Przydział pracowników</a></li>
                <?php endif; ?>
                <li class="nav-item d-flex align-items-center gap-2">
                    <img src="avatar.php" alt="Awatar" width="28" height="28" class="rounded-circle object-fit-cover">
                    <span class="text-white"><?= tekst($_SESSION['username']) ?></span>
                    <form method="post" action="logout.php" class="m-0">
                        <input type="hidden" name="csrf" value="<?= tekst(tokenFormularza()) ?>">
                        <button class="btn btn-sm btn-outline-light" type="submit">
                            <img src="media/menu_icons/wyloguj.svg" alt="" width="16" height="16">
                            Wyloguj
                        </button>
                    </form>
                </li>
			</ul> 
		</div> 
		

		
	</div> 
</nav>		
		
</div>
</header>
