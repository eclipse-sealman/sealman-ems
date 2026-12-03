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

import { useForm, FieldInterface, Button } from "@arteneo/forge";
import { CodeOutlined, SearchOutlined } from "@mui/icons-material";
import { FormControl, FormControlProps, FormHelperText, FormLabel, FormLabelProps, Box, Chip } from "@mui/material";
import { FormikValues, FormikProps, useFormikContext, getIn } from "formik";
import { type editor } from "monaco-editor";
import { Resizable } from "re-resizable";
import React from "react";
import { useTranslation } from "react-i18next";
import * as Yup from "yup";
import { MonacoEditor, MonacoEditorProps } from "~app/components/Common/MonacoEditor";

interface MonacoSpecificProps {
    languageInformation?: string;
    disableActionFormat?: boolean;
    disableActionFind?: boolean;
    onChange?: (
        path: string,
        // eslint-disable-next-line
        setFieldValue: (field: string, value: any, shouldValidate?: boolean) => void,
        event: editor.IModelContentChangedEvent,
        value: string,
        onChange: () => void,
        values: FormikValues,
        name: string,
    ) => void;
    monacoEditorProps?: MonacoEditorProps;
    formLabelProps?: FormLabelProps;
    formControlProps?: FormControlProps;
}

type MonacoProps = MonacoSpecificProps & FieldInterface;

/**
 * Documentation of Monaco:
 * https://github.com/suren-atoyan/monaco-react
 * https://microsoft.github.io/monaco-editor/api/modules/monaco.html
 */
const Monaco = ({
    languageInformation,
    disableActionFormat = false,
    disableActionFind = false,
    onChange,
    monacoEditorProps,
    formLabelProps,
    formControlProps,
    // eslint-disable-next-line
    validate: fieldValidate = (value: any, required: boolean) => {
        if (required && !Yup.string().required().isValidSync(value)) {
            return "validation.required";
        }

        return undefined;
    },
    ...field
}: MonacoProps) => {
    const { t } = useTranslation();
    const {
        values,
        touched,
        errors,
        submitCount,
        setFieldValue,
        registerField,
        unregisterField,
    }: FormikProps<FormikValues> = useFormikContext();
    const { resolveField } = useForm();
    const { name, path, label, error, hasError, help, required, disabled, hidden, validate } = resolveField({
        values,
        touched,
        errors,
        submitCount,
        validate: fieldValidate,
        ...field,
    });
    const monacoRef = React.useRef<null | editor.IStandaloneCodeEditor>(null);

    React.useEffect(() => {
        if (hidden || typeof validate === "undefined") {
            return;
        }

        registerField(path, {
            validate: () => validate,
        });

        return () => {
            unregisterField(path);
        };
    }, [hidden, registerField, unregisterField, path, validate]);

    if (hidden) {
        return null;
    }

    const onMount = (editor: editor.IStandaloneCodeEditor) => {
        monacoRef.current = editor;
    };

    const defaultOnChange = (value: string) => {
        setFieldValue(path, value);
    };

    const callableOnChange = (value: string | undefined, event: editor.IModelContentChangedEvent) => {
        const valueAsString = value ?? "";
        if (onChange) {
            onChange(
                path,
                setFieldValue,
                event,
                valueAsString ?? "",
                () => defaultOnChange(valueAsString),
                values,
                name,
            );
            return;
        }

        defaultOnChange(valueAsString);
    };

    const internalFormControlProps: FormControlProps = {
        error: hasError,
    };
    const mergedFormControlProps = Object.assign(internalFormControlProps, formControlProps);

    const internalFormLabelProps: FormLabelProps = {
        required,
    };
    const mergedFormLabelProps = Object.assign(internalFormLabelProps, formLabelProps);

    let helperText: undefined | React.ReactNode = undefined;

    if (hasError || help) {
        helperText = (
            <>
                {error}
                {hasError && <br />}
                {help}
            </>
        );
    }

    const internalMonacoEditorProps: MonacoEditorProps = {
        options: {
            readOnly: disabled,
        },
        onMount,
        onChange: callableOnChange,
        defaultValue: getIn(values, path, ""),
    };
    const mergedMonacoEditorProps = Object.assign(internalMonacoEditorProps, monacoEditorProps);

    const hasActionsBar = languageInformation || !disableActionFind || !disableActionFormat;

    return (
        <FormControl {...mergedFormControlProps}>
            {label && <FormLabel {...mergedFormLabelProps}>{label}</FormLabel>}
            <Box
                {...{
                    sx: {
                        overflow: "hidden",
                        borderRadius: 1,
                        borderWidth: 1,
                        borderStyle: "solid",
                        borderColor: "grey.400",
                    },
                }}
            >
                {hasActionsBar && (
                    <Box
                        {...{
                            sx: {
                                display: "flex",
                                gap: 1,
                                justifyContent: "flex-end",
                                p: 0.5,
                                borderBottomWidth: 1,
                                borderBottomStyle: "solid",
                                borderBottomColor: "grey.400",
                            },
                        }}
                    >
                        {languageInformation && (
                            <Chip
                                {...{
                                    label: languageInformation,
                                    variant: "outlined",
                                }}
                            />
                        )}
                        {!disableActionFind && (
                            <Button
                                {...{
                                    startIcon: <SearchOutlined />,
                                    size: "small",
                                    variant: "contained",
                                    color: "info",
                                    onClick: () => monacoRef.current?.getAction("actions.find")?.run(),
                                }}
                            >
                                {t("monaco.action.find")}
                            </Button>
                        )}
                        {!disableActionFormat && (
                            <Button
                                {...{
                                    startIcon: <CodeOutlined />,
                                    size: "small",
                                    variant: "contained",
                                    color: "info",
                                    onClick: () => monacoRef.current?.getAction("editor.action.formatDocument")?.run(),
                                }}
                            >
                                {t("monaco.action.format")}
                            </Button>
                        )}
                    </Box>
                )}
                <Resizable
                    {...{
                        defaultSize: {
                            width: "100%",
                            height: 300,
                        },
                        enable: {
                            top: false,
                            right: false,
                            bottom: true,
                            left: false,
                            topRight: false,
                            bottomRight: false,
                            bottomLeft: false,
                            topLeft: false,
                        },
                    }}
                >
                    <MonacoEditor {...mergedMonacoEditorProps} />
                </Resizable>
            </Box>
            {helperText && <FormHelperText>{helperText}</FormHelperText>}
        </FormControl>
    );
};

export default Monaco;
export { MonacoProps, MonacoSpecificProps };
