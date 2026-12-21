/*=====================================
 DOKO INA MAFITA — FAQ page JavaScript
======================================*/

document.addEventListener("DOMContentLoaded", function () {

    // ---------- Accordion ----------
    document.querySelectorAll(".faq-question").forEach(btn => {
        btn.addEventListener("click", function () {
            const item = this.closest(".faq-item");
            item.classList.toggle("open");
        });
    });

    // ---------- Live search ----------
    const searchInput = document.getElementById("faqSearch");
    const emptyState = document.getElementById("faqEmpty");

    if (searchInput) {
        searchInput.addEventListener("input", function () {
            const term = this.value.trim().toLowerCase();
            let visibleCount = 0;

            document.querySelectorAll(".faq-category-block").forEach(block => {
                let blockHasMatch = false;

                block.querySelectorAll(".faq-item").forEach(item => {
                    const question = item.getAttribute("data-question") || "";
                    const answer = item.getAttribute("data-answer") || "";
                    const matches = term === "" || question.includes(term) || answer.includes(term);

                    item.style.display = matches ? "" : "none";
                    if (matches) {
                        blockHasMatch = true;
                        visibleCount++;
                    }

                    // Auto-expand a matching item while searching, collapse when cleared
                    if (term !== "" && matches) {
                        item.classList.add("open");
                    } else if (term === "") {
                        item.classList.remove("open");
                    }
                });

                block.style.display = blockHasMatch ? "" : "none";
            });

            if (emptyState) {
                emptyState.style.display = visibleCount === 0 ? "block" : "none";
            }
        });
    }

});
