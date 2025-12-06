import { render } from '@wordpress/element';
import BookManager from './components/BookManager';
import './index.scss';

const App = () => {
    return (
        <div className="library-manager-dashboard">
            <h1>Library Manager</h1>
            <BookManager />
        </div>
    );
};

render( <App />, document.getElementById( 'library-manager-app' ) );
