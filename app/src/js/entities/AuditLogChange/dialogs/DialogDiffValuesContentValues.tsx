// Copyright (c) 2025 Contributors to the Eclipse Foundation.
//
// See the NOTICE file(s) distributed with this work for additional
// information regarding copyright ownership.
//
// This program and the accompanying materials are made available under the
// terms of the Apache License, Version 2.0 which is available at
// https://www.apache.org/licenses/LICENSE-2.0
//
// SPDX-License-Identifier: Apache-2.0

import { type editor } from "monaco-editor";
import React from "react";
import { MonacoEditor, MonacoEditorProps } from "~app/components/Common/MonacoEditor";

interface DialogDiffValuesContentValuesProps {
    values: string;
}

const DialogDiffValuesContentValues = ({ values }: DialogDiffValuesContentValuesProps) => {
    const monacoRef = React.useRef<null | editor.IStandaloneCodeEditor>(null);

    const onMount = (editor: editor.IStandaloneCodeEditor) => {
        monacoRef.current = editor;

        // Sadly it does not formatDocument when readOnly is true in the first place
        // Also timeout seems to be needed, otherwise it does not work
        // No other hook is available at time of writing
        setTimeout(() => {
            monacoRef.current
                ?.getAction("editor.action.formatDocument")
                ?.run()
                .then(() => editor.updateOptions({ readOnly: true }));
        }, 100);
    };

    const monacoEditorProps: MonacoEditorProps = {
        onMount,
        defaultValue: values,
        language: "json",
    };

    return <MonacoEditor {...monacoEditorProps} />;
};

export default DialogDiffValuesContentValues;
export { DialogDiffValuesContentValuesProps };
