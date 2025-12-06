import { useState } from '@wordpress/element';
import BookList from './BookList';
import BookForm from './BookForm';

const BookManager = () => {
    const [ view, setView ] = useState( 'list' );
    const [ currentBook, setCurrentBook ] = useState( null );

    const handleEdit = ( book ) => {
        setCurrentBook( book );
        setView( 'form' );
    };

    const handleAdd = () => {
        setCurrentBook( null );
        setView( 'form' );
    };

    const handleCancel = () => {
        setView( 'list' );
        setCurrentBook( null );
    };

    const handleSave = () => {
        setView( 'list' );
        setCurrentBook( null );
    };

    return (
        <div>
            { view === 'list' ? (
                <BookList 
                    onAdd={ handleAdd } 
                    onEdit={ handleEdit } 
                />
            ) : (
                <BookForm 
                    book={ currentBook } 
                    onCancel={ handleCancel } 
                    onSave={ handleSave } 
                />
            ) }
        </div>
    );
};

export default BookManager;
