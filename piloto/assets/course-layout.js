/* Keep the navigation inside the lesson; Boost emits the output hook after its layout. */
(() => {
    const positionNavigation = () => {
        const navigation = document.querySelector('.portal-course-pagination');
        const main = document.getElementById('region-main');
        if (navigation && main && !main.contains(navigation)) {
            main.append(navigation);
        }
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', positionNavigation, {once: true});
    } else {
        positionNavigation();
    }
})();
